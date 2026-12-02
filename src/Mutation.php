<?php

/** Scoped authorization for validated model writes. @since 2.0.0 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

final class Mutation
{
   private static bool $active = false;

   public static function allowed(): bool {
       return self::$active;
   }

   public static function perform(callable $operation): mixed {
       $previous = self::$active;
       self::$active = true;
      try {
          return $operation();
      } finally {
          self::$active = $previous;
      }
   }
}
