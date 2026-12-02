"""Run with Playwright and local Chromium. The HTTP fixture isolates the real editor assets."""
import json
import os
from pathlib import Path
from urllib.parse import urlparse

from playwright.sync_api import expect, sync_playwright

ROOT = Path(__file__).resolve().parents[2]
SAMPLE = json.loads((ROOT / "tests/integration/branches.json").read_text())["workflow"]
ACTION = SAMPLE["steps"][0]["action_class"]
CONDITION = next(node for node in SAMPLE["graph"]["nodes"] if node["type"] == "condition")["conditions"][0]["condition_class"]
CATALOG = {
    "actions": [{"class": ACTION, "label": "Ajouter un suivi", "config_fields": {
        "content": {"label": "Contenu du suivi", "type": "textarea", "required": True}}}],
    "conditions": [{"class": CONDITION, "label": "Comparer un champ", "param_fields": {}}],
    "events": [{"id": "manual", "name": "Manuel"}],
    "policies": [{"id": "once_per_object", "name": "Une fois par objet"}],
    "operators": [], "fields": [], "lookups": {}, "templates": [],
}
BASE = "https://glpi.test/plugins/glpiworkflow"
record = None
deny_write = False


def serve(route):
    global record
    path = urlparse(route.request.url).path.split("/plugins/glpiworkflow/")[-1]
    if path.startswith(("js/", "css/")):
        return route.fulfill(path=ROOT / "public" / path)
    if path.startswith("Workflow/"):
        existing = path.endswith("/7")
        return route.fulfill(content_type="text/html; charset=utf-8", headers={
            "Content-Security-Policy": "default-src 'none'; script-src 'nonce-fixture' 'strict-dynamic'; "
                                       "style-src 'self' 'unsafe-inline'; connect-src 'self'"
        }, body=f"""<!doctype html><meta charset=utf-8><link rel=stylesheet href="{BASE}/css/workflow.css">
            <section id="workflow-app" class="wf-app" data-base="{BASE}" data-token="fixture"
            data-id="{7 if existing else 0}" data-new="{0 if existing else 1}"
            data-create="1" data-entity="0" data-update="1"><div id="wf-status"></div>
            <div id="wf-content"></div></section><script nonce="fixture" src="{BASE}/js/graph.js"></script>
            <script nonce="fixture" src="{BASE}/js/workflow.js"></script>""")
    if path == "api/catalog":
        data = CATALOG
    elif path.endswith("/save"):
        assert route.request.headers.get("x-glpi-csrf-token") == "fixture"
        if deny_write:
            return route.fulfill(status=403, json={"success": False, "error": "Session expirée"})
        request = route.request.post_data_json
        record = {"id": 7, "revision": 1 + (record["revision"] if record else 0),
                  "is_active": request["publish"], "definition": request["definition"]}
        data = record
    elif path == "api/workflows/7":
        data = record
    else:
        raise AssertionError(f"Unexpected request: {path}")
    route.fulfill(json={"success": True, "data": data})


def main():
    global deny_write
    with sync_playwright() as playwright:
        browser = playwright.chromium.launch(executable_path=os.getenv("CHROMIUM", "/usr/bin/chromium"))
        page = browser.new_page(viewport={"width": 1500, "height": 960})
        errors = []
        page.on("pageerror", lambda error: errors.append(str(error)))
        page.route("**/*", serve)
        page.goto(BASE + "/Workflow/Form")
        stage = page.locator(".wf-graph-stage")
        expect(stage).to_be_visible()
        node = lambda identifier: stage.locator(f'[data-id="{identifier}"]')
        port = lambda identifier, key: node(identifier).locator(f'[data-port="{key}"]')
        palette = page.locator(".wf-graph-palette")
        # Give each card its own position. Use native HTML drag/drop via the mouse.
        for kind, x, y in (("condition", 235, 230), ("action", 525, 16), ("action", 540, 255)):
            palette.locator(f'[data-node-type="{kind}"]').drag_to(stage, target_position={"x": x, "y": y})
        expect(stage.locator(".wf-graph-node")).to_have_count(5)
        for source, output, target in (("start", "next", "condition-1"), ("condition-1", "yes", "action-1"),
                                      ("condition-1", "no", "action-2"), ("action-1", "next", "end"),
                                      ("action-2", "next", "end")):
            if output == "yes":
                port(source, output).drag_to(port(target, "in"))
            else:
                port(source, output).click()
                port(target, "in").click()
            expect(stage.locator(f'path[data-from="{source}"][data-port="{output}"][data-to="{target}"]')).to_have_count(1)
        handle = node("condition-1").locator(".wf-node-title")
        before = node("condition-1").evaluate("e => e.offsetLeft")
        handle.hover()
        page.mouse.down()
        box = handle.bounding_box()
        page.mouse.move(box["x"] + box["width"] / 2 + 38, box["y"] + box["height"] / 2 + 20, steps=7)
        page.mouse.up()
        after = node("condition-1").evaluate("e => e.offsetLeft")
        assert after != before, "Drag did not change the stored node position"
        for index in (1, 2):
            node(f"action-{index}").locator(".wf-node-title").click()
            page.get_by_label("Contenu du suivi").fill("Recette " + str(index))
        # Unfocus text inputs to commit GLPI's change-based form controls.
        page.get_by_label("Contenu du suivi").press("Tab")
        name = page.get_by_label("Nom du workflow")
        for details in page.locator("details").all():
            if not name.is_visible():
                details.evaluate("e => e.open = true")
        name.fill("Recette navigateur")
        name.press("Tab")
        deny_write = True
        page.get_by_role("button", name="Enregistrer le brouillon").click()
        expect(page.locator("#wf-status")).to_contain_text("session")
        expect(stage.locator(".wf-graph-node")).to_have_count(5)
        deny_write = False
        page.get_by_role("button", name="Enregistrer le brouillon").click()
        expect(page.locator("#wf-status")).to_contain_text("enregistré")
        assert len(record["definition"]["graph"]["edges"]) == 5
        page.goto(BASE + "/Workflow/Designer/7")
        expect(stage.locator("path[data-from]")).to_have_count(5)
        assert node("condition-1").evaluate("e => e.offsetLeft") == after
        assert not errors, errors
        print("PASS Chromium: create, drop, move, wire Yes/No, denied save, save, reopen, CSP")
        browser.close()


if __name__ == "__main__":
    main()
