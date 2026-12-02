"""Load-test skeleton for the GLPI Workflow Manager designer endpoints.

Run only against an isolated GLPI 11 test instance.

Example:
    pip install locust
    export GLPI_COOKIE_NAME='glpi_...'
    export GLPI_COOKIE_VALUE='...'
    export GLPI_WORKFLOW_ID='1'
    locust -f tests/load/locustfile.py --host http://localhost:8081

The cookie values are deliberately read from environment variables and are never
stored in the repository.
"""

import os

from locust import HttpUser, between, task


class WorkflowDesignerUser(HttpUser):
    """Exercise read-only endpoints used by the workflow designer."""

    wait_time = between(1, 3)

    def on_start(self) -> None:
        """Inject an authenticated GLPI session cookie when one is supplied."""
        cookie_name = os.getenv("GLPI_COOKIE_NAME", "")
        cookie_value = os.getenv("GLPI_COOKIE_VALUE", "")
        if cookie_name and cookie_value:
            self.client.cookies.set(cookie_name, cookie_value)

    @task(3)
    def trigger_catalog(self) -> None:
        """Read the trigger catalog for tickets."""
        self.client.get(
            "/plugins/glpiworkflow/ajax/TriggerCatalog/Ticket",
            name="[WORKFLOW] Trigger catalog",
        )

    @task(1)
    def workflow_trigger(self) -> None:
        """Read one workflow trigger when GLPI_WORKFLOW_ID is configured."""
        workflow_id = os.getenv("GLPI_WORKFLOW_ID", "")
        if not workflow_id.isdigit():
            return

        self.client.get(
            f"/plugins/glpiworkflow/ajax/Workflow/{workflow_id}/trigger",
            name="[WORKFLOW] Trigger config",
        )
