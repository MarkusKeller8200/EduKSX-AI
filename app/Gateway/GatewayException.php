<?php

namespace App\Gateway;

use RuntimeException;

/** Fehler beim Aufruf eines Betriebsorts oder Werkzeugs. Die Meldung nennt nur die Art, nie Inhalte oder Schlüssel. */
final class GatewayException extends RuntimeException {}
