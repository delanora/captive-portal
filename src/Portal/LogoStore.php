<?php

declare(strict_types=1);

namespace App\Portal;

/**
 * Logos dos sites. O arquivo enviado nunca é guardado como veio: é decodificado e regravado como PNG
 * (no máximo 512 px), o que descarta metadados e qualquer conteúdo embutido. SVG não é aceito.
 * Ficam fora do webroot e são servidos pela aplicação com tipo fixo image/png.
 */
final class LogoStore
{
    public const MAX_BYTES = 1_048_576; // 1 MB
    public const MAX_LADO = 512;
    private const MAX_ORIGEM = 4000;

    public function __construct(private readonly string $dir)
    {
    }

    /**
     * @param array{tmp_name?: string, error?: int, size?: int} $upload entrada de $_FILES
     * @return string nome do arquivo gravado
     */
    public function store(int $siteId, array $upload): string
    {
        $erro = (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($erro === UPLOAD_ERR_NO_FILE) {
            throw new \InvalidArgumentException('Selecione uma imagem.');
        }
        if ($erro === UPLOAD_ERR_INI_SIZE || $erro === UPLOAD_ERR_FORM_SIZE || (int) ($upload['size'] ?? 0) > self::MAX_BYTES) {
            throw new \InvalidArgumentException('A imagem deve ter no máximo 1 MB.');
        }
        $tmp = (string) ($upload['tmp_name'] ?? '');
        if ($erro !== UPLOAD_ERR_OK || $tmp === '' || !is_uploaded_file($tmp)) {
            throw new \InvalidArgumentException('Falha no envio da imagem. Tente novamente.');
        }

        $info = @getimagesize($tmp);
        $tipos = [IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
        if ($info === false || !isset($tipos[$info[2]])) {
            throw new \InvalidArgumentException('Formato não aceito. Use PNG, JPG ou WebP.');
        }
        [$w, $h] = $info;
        if ($w < 16 || $h < 16 || $w > self::MAX_ORIGEM || $h > self::MAX_ORIGEM) {
            throw new \InvalidArgumentException('A imagem deve ter entre 16 e 4000 px de lado.');
        }

        $orig = @$tipos[$info[2]]($tmp);
        if ($orig === false) {
            throw new \InvalidArgumentException('Não foi possível ler a imagem.');
        }

        $escala = min(1.0, self::MAX_LADO / max($w, $h));
        $nw = max(1, (int) round($w * $escala));
        $nh = max(1, (int) round($h * $escala));

        $img = imagecreatetruecolor($nw, $nh);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
        imagecopyresampled($img, $orig, 0, 0, 0, 0, $nw, $nh, $w, $h);

        $nome = sprintf('site-%d-%s.png', $siteId, bin2hex(random_bytes(8)));
        $destino = $this->path($nome);
        if (!imagepng($img, $destino, 9)) {
            throw new \RuntimeException('Não foi possível gravar o logo.');
        }
        @chmod($destino, 0640);

        return $nome;
    }

    public function delete(?string $nome): void
    {
        if ($nome !== null && self::nomeValido($nome)) {
            @unlink($this->path($nome));
        }
    }

    /** Caminho do arquivo, ou null se não existir. */
    public function file(?string $nome): ?string
    {
        if ($nome === null || !self::nomeValido($nome)) {
            return null;
        }
        $p = $this->path($nome);
        return is_file($p) ? $p : null;
    }

    private function path(string $nome): string
    {
        return rtrim($this->dir, '/') . '/' . $nome;
    }

    private static function nomeValido(string $nome): bool
    {
        return preg_match('/^site-\d+-[0-9a-f]{16}\.png$/', $nome) === 1;
    }
}
