<?php
declare(strict_types=1);

namespace Fpc;

/**
 * Sesiones de ADMINISTRACIÓN: tabla propia (admin_sesiones), cookie propia (__Host-fpcgestion)
 * y solo válidas en el subdominio de gestión. Duran poco y se revalidan contra la tabla
 * administradores en cada petición: desactivar a alguien allí le corta el acceso al momento.
 */
final class SesionAdmin
{
    private const COOKIE = '__Host-fpcgestion';

    public function __construct(
        public readonly string $idHash,
        public readonly int $adminId,
        public readonly string $email,
        public readonly string $nombre,
    ) {}

    public static function crear(array $admin): self
    {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $segundos = Config::SESION_HORAS_ADMIN * 3600;
        Db::ejecutar(
            'INSERT INTO admin_sesiones (id_hash, admin_id, expira_en, ip, agente) VALUES (?, ?, ?, ?, ?)',
            [$hash, $admin['id'], gmdate('Y-m-d H:i:s', time() + $segundos), Peticion::ip(), mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255)],
        );
        setcookie(self::COOKIE, $token, [
            'expires'  => time() + $segundos,
            'path'     => '/',
            'secure'   => true,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        Db::ejecutar('UPDATE administradores SET ultimo_acceso = UTC_TIMESTAMP() WHERE id = ?', [$admin['id']]);
        return new self($hash, (int) $admin['id'], $admin['email'], $admin['nombre']);
    }

    public static function actual(): ?self
    {
        $token = $_COOKIE[self::COOKIE] ?? '';
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $hash = hash('sha256', $token);
        $f = Db::uno(
            'SELECT s.id_hash, s.visto_en, a.id, a.email, a.nombre FROM admin_sesiones s
             JOIN administradores a ON a.id = s.admin_id AND a.activo = 1
             WHERE s.id_hash = ? AND s.expira_en > UTC_TIMESTAMP()',
            [$hash],
        );
        if (!$f) {
            return null;
        }
        if (strtotime($f['visto_en'] . ' UTC') < time() - 300) {
            Db::ejecutar('UPDATE admin_sesiones SET visto_en = UTC_TIMESTAMP() WHERE id_hash = ?', [$hash]);
        }
        return new self($hash, (int) $f['id'], $f['email'], $f['nombre']);
    }

    public function cerrar(): void
    {
        Db::ejecutar('DELETE FROM admin_sesiones WHERE id_hash = ?', [$this->idHash]);
        setcookie(self::COOKIE, '', ['expires' => 1, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']);
    }

    public static function limpiarCaducadas(): void
    {
        Db::ejecutar('DELETE FROM admin_sesiones WHERE expira_en < UTC_TIMESTAMP()');
        Db::ejecutar('DELETE FROM admin_enlaces WHERE expira_en < UTC_TIMESTAMP() - INTERVAL 1 DAY');
    }
}
