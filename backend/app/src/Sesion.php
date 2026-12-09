<?php
declare(strict_types=1);

namespace Fpc;

/**
 * Sesiones propias en BBDD. La cookie es __Host- (solo HTTPS, sin dominio, ruta /),
 * HttpOnly y SameSite=Strict; en la tabla solo se guarda su hash.
 */
final class Sesion
{
    private const COOKIE = '__Host-fpc';

    public function __construct(
        public readonly string $idHash,
        public readonly string $email,
        public ?int $jugadorId,
        public readonly bool $esAdmin,
    ) {}

    public static function crear(string $email, ?int $jugadorId, bool $esAdmin): self
    {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $segundos = $esAdmin ? Config::SESION_HORAS_ADMIN * 3600 : Config::SESION_DIAS_JUGADOR * 86400;
        Db::ejecutar(
            'INSERT INTO sesiones (id_hash, email, jugador_id, es_admin, expira_en, ip, agente) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$hash, $email, $jugadorId, $esAdmin ? 1 : 0, gmdate('Y-m-d H:i:s', time() + $segundos), Peticion::ip(), mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255)],
        );
        setcookie(self::COOKIE, $token, [
            'expires'  => time() + $segundos,
            'path'     => '/',
            'secure'   => true,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        return new self($hash, $email, $jugadorId, $esAdmin);
    }

    public static function actual(): ?self
    {
        $token = $_COOKIE[self::COOKIE] ?? '';
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $hash = hash('sha256', $token);
        $f = Db::uno('SELECT * FROM sesiones WHERE id_hash = ? AND expira_en > UTC_TIMESTAMP()', [$hash]);
        if (!$f) {
            return null;
        }
        // El rol de admin se vuelve a comprobar contra la lista fija en cada petición.
        $esAdmin = (bool) $f['es_admin'] && Config::esAdmin($f['email']);
        if ((bool) $f['es_admin'] && !$esAdmin) {
            self::cerrarHash($hash);
            return null;
        }
        if (strtotime($f['visto_en'] . ' UTC') < time() - 300) {
            Db::ejecutar('UPDATE sesiones SET visto_en = UTC_TIMESTAMP() WHERE id_hash = ?', [$hash]);
        }
        return new self($hash, $f['email'], $f['jugador_id'] !== null ? (int) $f['jugador_id'] : null, $esAdmin);
    }

    public function elegirJugador(int $jugadorId): void
    {
        Db::ejecutar('UPDATE sesiones SET jugador_id = ? WHERE id_hash = ?', [$jugadorId, $this->idHash]);
        $this->jugadorId = $jugadorId;
    }

    public function cerrar(): void
    {
        self::cerrarHash($this->idHash);
        setcookie(self::COOKIE, '', ['expires' => 1, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']);
    }

    private static function cerrarHash(string $hash): void
    {
        Db::ejecutar('DELETE FROM sesiones WHERE id_hash = ?', [$hash]);
    }

    public static function limpiarCaducadas(): void
    {
        Db::ejecutar('DELETE FROM sesiones WHERE expira_en < UTC_TIMESTAMP()');
        Db::ejecutar('DELETE FROM accesos_enlace WHERE expira_en < UTC_TIMESTAMP() - INTERVAL 1 DAY');
        Db::ejecutar('DELETE FROM limites WHERE ventana < UTC_TIMESTAMP() - INTERVAL 1 DAY');
    }
}
