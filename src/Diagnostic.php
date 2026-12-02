<?php

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

use Toolbox;

final class Diagnostic
{
    /** Correlate unexpected failures without recording request values, SQL or stack arguments. */
   public static function record(\Throwable $error): string {
       $reference = bin2hex(random_bytes(8));
       Toolbox::logInFile(
           'php-errors',
           sprintf("glpiworkflow [%s] %s in %s:%d\n", $reference, $error::class, basename($error->getFile()), $error->getLine())
       );
       return 'Erreur interne. Référence de diagnostic : ' . $reference;
   }
}
