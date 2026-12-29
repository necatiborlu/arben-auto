<?php
/**
 * ARBEN AUTO — Araç Bilgilendirme Formu (PDF)
 * Saf PHP: sayfa GD ile (Inter yazı tipiyle, Türkçe karakter destekli) çizilir,
 * ardından JPEG olarak küçük bir PDF dosyasına gömülür. Ek kütüphane gerekmez.
 * Fiyat, fatura ifadesi ve imza alanı İÇERMEZ.
 */
if (!defined('ARBEN')) { http_response_code(403); exit; }

class FormPdf
{
    private const DPI = 200;
    private int $W;
    private int $H;
    private float $k;            // mm → px
    private $im;                 // aktif sayfa
    private array $pages = [];   // JPEG baytları
    private float $y = 0;        // mm
    private array $c = [];       // renkler
    private string $fontDir;
    private array $hdr;          // sonraki sayfa başlığı için

    private const M = 18;        // kenar boşluğu (mm)

    public function __construct()
    {
        $this->k = self::DPI / 25.4;
        $this->W = (int)round(210 * $this->k);
        $this->H = (int)round(297 * $this->k);
        $this->fontDir = __DIR__ . '/fonts/';
    }

    // ------------------------------------------------------------------ çizim yardımcıları
    private function px(float $mm): int { return (int)round($mm * $this->k); }
    private function font(string $w): string
    {
        $map = ['r' => 'Inter-Regular.otf', 's' => 'Inter-SemiBold.otf', 'b' => 'Inter-Bold.otf', 'l' => 'Inter-Light.otf', 'i' => 'Inter-Italic.otf'];
        return $this->fontDir . ($map[$w] ?? $map['r']);
    }
    private function gsize(float $pt): float { return $pt * self::DPI / 96; }
    private function col(string $hex)
    {
        $hex = ltrim($hex, '#');
        return imagecolorallocate($this->im, hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2)));
    }
    public function textWidth(string $s, float $pt, string $w = 'r', float $spacing = 0): float
    {
        if ($s === '') return 0;
        if ($spacing > 0) {
            $total = 0;
            foreach (mb_str_split($s) as $ch) $total += $this->textWidth($ch, $pt, $w) + $spacing;
            return $total - $spacing;
        }
        $b = imagettfbbox($this->gsize($pt), 0, $this->font($w), $s);
        return (max($b[2], $b[4]) - min($b[0], $b[6])) / $this->k;
    }
    /** $y = taban çizgisi (mm) */
    private function text(float $x, float $y, string $s, float $pt, string $w = 'r', string $color = 'ink', string $align = 'L', float $spacing = 0): void
    {
        if ($s === '') return;
        $tw = $this->textWidth($s, $pt, $w, $spacing);
        if ($align === 'R') $x -= $tw;
        elseif ($align === 'C') $x -= $tw / 2;
        $cc = $this->c[$color] ?? $this->col($color);
        if ($spacing > 0) {
            foreach (mb_str_split($s) as $ch) {
                imagettftext($this->im, $this->gsize($pt), 0, $this->px($x), $this->px($y), $cc, $this->font($w), $ch);
                $x += $this->textWidth($ch, $pt, $w) + $spacing;
            }
            return;
        }
        imagettftext($this->im, $this->gsize($pt), 0, $this->px($x), $this->px($y), $cc, $this->font($w), $s);
    }
    /** Metni genişliğe göre satırlara böler */
    private function wrap(string $s, float $maxW, float $pt, string $w = 'r'): array
    {
        $out = [];
        foreach (preg_split("/\r\n|\n|\r/", trim($s)) as $para) {
            $words = preg_split('/\s+/u', trim($para));
            $line = '';
            foreach ($words as $word) {
                if ($word === '') continue;
                $try = $line === '' ? $word : "$line $word";
                if ($this->textWidth($try, $pt, $w) <= $maxW) { $line = $try; continue; }
                if ($line !== '') $out[] = $line;
                // Tek kelime sığmıyorsa harf harf böl
                while ($this->textWidth($word, $pt, $w) > $maxW && mb_strlen($word) > 1) {
                    $n = mb_strlen($word);
                    while ($n > 1 && $this->textWidth(mb_substr($word, 0, $n), $pt, $w) > $maxW) $n--;
                    $out[] = mb_substr($word, 0, $n);
                    $word = mb_substr($word, $n);
                }
                $line = $word;
            }
            if ($line !== '') $out[] = $line;
        }
        return $out ?: [''];
    }
    private function rect(float $x, float $y, float $w, float $h, string $color): void
    {
        imagefilledrectangle($this->im, $this->px($x), $this->px($y), $this->px($x + $w), $this->px($y + $h), $this->c[$color] ?? $this->col($color));
    }
    private function round(float $x, float $y, float $w, float $h, float $r, string $color): void
    {
        $cc = $this->c[$color] ?? $this->col($color);
        $X = $this->px($x); $Y = $this->px($y); $X2 = $this->px($x + $w); $Y2 = $this->px($y + $h); $R = $this->px($r);
        imagefilledrectangle($this->im, $X + $R, $Y, $X2 - $R, $Y2, $cc);
        imagefilledrectangle($this->im, $X, $Y + $R, $X2, $Y2 - $R, $cc);
        foreach ([[$X + $R, $Y + $R], [$X2 - $R, $Y + $R], [$X + $R, $Y2 - $R], [$X2 - $R, $Y2 - $R]] as [$cx, $cy]) {
            imagefilledellipse($this->im, $cx, $cy, $R * 2, $R * 2, $cc);
        }
    }
    /** Kenarlıklı yuvarlak kutu */
    private function box(float $x, float $y, float $w, float $h, float $r, string $border, string $fill = 'white', float $t = 0.35): void
    {
        $this->round($x, $y, $w, $h, $r, $border);
        $this->round($x + $t, $y + $t, $w - 2 * $t, $h - 2 * $t, max(0.1, $r - $t), $fill);
    }
    private function line(float $x1, float $y1, float $x2, float $y2, string $color, float $t = 0.3): void
    {
        $w = max(1, $this->px($t));
        if (abs($y1 - $y2) < 0.01) $this->rect(min($x1, $x2), $y1 - $t / 2, abs($x2 - $x1), $t, $color);
        else $this->rect($x1 - $t / 2, min($y1, $y2), $t, abs($y2 - $y1), $color);
    }

    // ------------------------------------------------------------------ sayfa yönetimi
    private function newPage(bool $first = false): void
    {
        if ($this->im) $this->finishPage();
        $this->im = imagecreatetruecolor($this->W, $this->H);
        imagealphablending($this->im, true);
        $this->c = [
            'white' => $this->col('#ffffff'),
            'ink'   => $this->col('#1f2a44'),
            'text'  => $this->col('#3a4358'),
            'muted' => $this->col('#7a8296'),
            'acc'   => $this->col('#e5484d'),
            'acc2'  => $this->col('#f39a77'),
            'line'  => $this->col('#f1b3b6'),
            'soft'  => $this->col('#fdf1f1'),
            'grid'  => $this->col('#f6d2d4'),
            'blue'  => $this->col('#1d4ed8'),
            'gold'  => $this->col('#ffd200'),
            'green' => $this->col('#12805c'),
            'red'   => $this->col('#d92d20'),
        ];
        imagefilledrectangle($this->im, 0, 0, $this->W, $this->H, $this->c['white']);
        if (!$first) {
            // Devam sayfası başlığı
            $this->text(self::M, 16, $this->hdr['shop'], 11, 'b', 'ink');
            $this->text(210 - self::M, 16, $this->hdr['label'], 9, 's', 'acc', 'R');
            $this->line(self::M, 20, 210 - self::M, 20, 'grid', 0.3);
            $this->y = 28;
        }
    }
    private function finishPage(): void
    {
        ob_start();
        imagejpeg($this->im, null, 90);
        $this->pages[] = ob_get_clean();
        $this->im = null;
    }
    private const BOTTOM = 297 - 22; // içerik alt sınırı (mm)
    private function ensure(float $h, ?callable $onNew = null): void
    {
        if ($this->y + $h > self::BOTTOM) {
            $this->newPage();
            if ($onNew) $onNew();
        }
    }

    // ------------------------------------------------------------------ logo
    private function logoPng(float $x, float $y, float $w): bool
    {
        $path = __DIR__ . '/../images/logo.png';
        if (!is_file($path)) return false;
        $src = @imagecreatefrompng($path);
        if (!$src) return false;
        $sw = imagesx($src);
        $sh = imagesy($src);
        if ($sw <= 0 || $sh <= 0) { unset($src); return false; }
        $h = $w * ($sh / $sw);
        imagealphablending($this->im, true);
        imagecopyresampled(
            $this->im,
            $src,
            $this->px($x),
            $this->px($y),
            0,
            0,
            $this->px($w),
            $this->px($h),
            $sw,
            $sh
        );
        unset($src);
        return true;
    }

    /** Sağ üstte logo, solda işletme bilgisi. Sol sütunun bittiği y'yi döndürür. */
    private function brandHeader(array $shop, string $label): float
    {
        $M = self::M; $R = 210 - $M;
        $shopName = $shop['shop_name'] ?? 'ARBEN AUTO';
        $lw = 70;
        if (!$this->logoPng($R - $lw, 14, $lw)) {
            $parts = preg_split('/\s+/', trim($shopName), 2);
            $this->text($R, 22.5, mb_strtoupper($parts[0], 'UTF-8'), 22, 'b', 'ink', 'R');
            if (!empty($parts[1])) $this->text($R, 31.5, mb_strtoupper($parts[1], 'UTF-8'), 22, 'b', 'ink', 'R');
            $this->text($R, 38.5, $shop['shop_tagline'] ?? 'Servis & Bakım Takip', 9, 'r', 'acc', 'R');
        }
        $y = 22;
        $this->text($M, $y, $label, 8.5, 'b', 'acc'); $y += 5;
        $this->text($M, $y, $shopName, 9.5, 's', 'ink'); $y += 4.6;
        foreach ($this->wrap($shop['address'] ?? '', 92, 9) as $ln) { $this->text($M, $y, $ln, 9, 'r', 'text'); $y += 4.4; }
        if (!empty($shop['phone'])) { $this->text($M, $y, $shop['phone'], 9, 'r', 'text'); $y += 4.4; }
        if (!empty($shop['email'])) { $this->text($M, $y, 'E-posta: ' . $shop['email'], 9, 'r', 'text'); $y += 4.4; }
        return $y;
    }

    /** Son sayfanın altına başlık + not + numara */
    private function footerBlock(string $title, string $note, string $noLabel, string $noValue, array $shop): void
    {
        $M = self::M; $R = 210 - $M;
        $fy = 297 - 35;
        if ($this->y > $fy - 10) $this->newPage(); // alt bilgi için yer yoksa yeni sayfa
        $this->line($M, $fy - 6, $R, $fy - 6, 'grid', 0.3);
        $this->text($M, $fy + 4, $title, 17, 'l', 'ink', 'L', 0.9);
        $ny = $fy + 10.5;
        foreach ($this->wrap($note, 108, 8, 'i') as $ln) { $this->text($M, $ny, $ln, 8, 'i', 'text'); $ny += 4; }
        $this->text($R, $fy + 4, $noLabel, 7.5, 'r', 'muted', 'R');
        $this->text($R, $fy + 8.6, $noValue, 9.5, 's', 'ink', 'R');
        $this->text($R, $fy + 14, 'Düzenlenme: ' . date('d.m.Y H:i'), 7.5, 'r', 'muted', 'R');
        if (!empty($shop['phone'])) $this->text($R, $fy + 18.4, 'Bilgi: ' . $shop['phone'], 7.5, 's', 'acc', 'R');
    }

    // ------------------------------------------------------------------ ana çizim
    /**
     * @param array $shop     ayarlar (shop_name, phone, address, email, ...)
     * @param array $sv       servis + araç + müşteri alanları
     * @param array $items    parça/işlem satırları
     */
    public function render(array $shop, array $sv, array $items, string $siteUrl = ''): string
    {
        $M = self::M; $R = 210 - $M; $CW = $R - $M;
        $shopName = $shop['shop_name'] ?? 'ARBEN AUTO';
        $plate = $sv['plate_display'] ?? '';
        $this->hdr = ['shop' => $shopName, 'label' => 'Araç Bilgilendirme Formu · ' . $plate];
        $this->newPage(true);

        $y = $this->brandHeader($shop, 'SERVİS VEREN');

        // ---- Sol: müşteri & araç
        $y += 4;
        $this->text($M, $y, 'MÜŞTERİ & ARAÇ', 8.5, 'b', 'acc'); $y += 5;
        $this->text($M, $y, $sv['customer'] ?: '—', 9.5, 's', 'ink'); $y += 4.6;
        if (!empty($sv['phone'])) { $this->text($M, $y, $sv['phone'], 9, 'r', 'text'); $y += 4.4; }
        $car = trim(implode(' ', array_filter([$sv['model_year'] ?? '', $sv['brand'] ?? '', $sv['model'] ?? ''])));
        if ($car !== '') { $this->text($M, $y, $car . (!empty($sv['variant']) ? ' · ' . $sv['variant'] : ''), 9, 'r', 'text'); $y += 4.4; }
        if (!empty($sv['vin'])) { $this->text($M, $y, 'Şasi No: ' . $sv['vin'], 9, 'r', 'text'); $y += 4.4; }
        if (!empty($sv['color'])) { $this->text($M, $y, 'Renk: ' . $sv['color'], 9, 'r', 'text'); $y += 4.4; }
        $leftEnd = $y;

        // ---- Sağ: plaka + tarih özeti
        $bx = 122; $by = 50; $bw = $R - $bx;
        $this->box($bx, $by, $bw, 33, 3, 'line', 'soft');
        $this->text($bx + 5, $by + 7.5, 'PLAKA', 7.5, 'b', 'acc');
        // Plaka çizimi
        $pw = 52; $ph = 11; $px = $bx + 5; $py = $by + 10;
        $this->round($px, $py, $pw, $ph, 1.4, 'ink');
        $this->round($px + 0.45, $py + 0.45, $pw - 0.9, $ph - 0.9, 1.1, 'white');
        $this->rect($px + 0.45, $py + 0.45, 7, $ph - 0.9, 'blue');
        $this->text($px + 4, $py + 8.6, 'TR', 6.5, 'b', 'white', 'C');
        imagefilledellipse($this->im, $this->px($px + 4), $this->px($py + 3.2), $this->px(1.1), $this->px(1.1), $this->c['gold']);
        $this->text($px + 7 + ($pw - 7) / 2, $py + 7.9, $plate, 13, 'b', 'ink', 'C', 0.5);
        $this->text($bx + 5, $by + 27.5, 'Servis Tarihi', 8, 'r', 'muted');
        $this->text($bx + 5 + 32, $by + 27.5, 'Araç KM', 8, 'r', 'muted');
        $this->text($bx + 5, $by + 31.3, $this->dateTr($sv['service_date'] ?? ''), 9.5, 's', 'ink');
        $this->text($bx + 5 + 32, $by + 31.3, number_format((int)($sv['km'] ?? 0), 0, ',', '.') . ' km', 9.5, 's', 'ink');

        $this->y = max($leftEnd, $by + 33) + 8;

        // ---- Tablo: yapılan işlemler & parçalar (fiyatsız)
        $cols = [['Yapılan İşlem / Parça', 0.44, 'L', 's', 'ink'], ['Detay', 0.40, 'L', 'r', 'text'], ['Miktar', 0.16, 'C', 'r', 'text']];
        $rows = [];
        foreach ($items as $it) $rows[] = [$it['name'], $it['detail'] ?? '', $this->qty((float)($it['qty'] ?? 1))];
        if (!$rows) $rows[] = [$sv['title'] ?? 'Servis işlemi', $sv['service_type'] ?? '', '1'];
        $this->table($M, $CW, $cols, $rows);

        // ---- Özet + sonraki bakım
        $this->y += 7;
        $this->ensure(34);
        $y0 = $this->y;
        $info = [
            ['İşlem Türü', $sv['service_type'] ?? ''],
            ['Servis Tarihi', $this->dateTr($sv['service_date'] ?? '')],
            ['Araç KM', number_format((int)($sv['km'] ?? 0), 0, ',', '.') . ' km'],
            ['Sorumlu Usta', $sv['technician'] ?? ''],
            ['Garanti', $sv['warranty'] ?? ''],
        ];
        $yy = $y0 + 4;
        foreach ($info as [$k, $v]) {
            if ($v === '' || $v === null) continue;
            $this->text($M, $yy, $k . ':', 10, 's', 'ink');
            $this->text($M + 31, $yy, (string)$v, 10, 'r', 'text');
            $yy += 5.2;
        }
        $this->text($R, $y0 + 4, 'SONRAKİ BAKIM', 8.5, 'b', 'acc', 'R');
        if (!empty($sv['next_service_km'])) {
            $this->text($R, $y0 + 13.5, number_format((int)$sv['next_service_km'], 0, ',', '.') . ' km', 18, 'b', 'ink', 'R');
            $sub = !empty($sv['next_service_date']) ? 'veya ' . $this->dateTr($sv['next_service_date']) . ' (hangisi önce gelirse)' : 'Kilometre esaslı bakım planı';
            $this->text($R, $y0 + 19.5, $sub, 8.5, 'r', 'muted', 'R');
        } else {
            $this->text($R, $y0 + 11, 'Belirtilmedi', 10, 's', 'muted', 'R');
        }
        $this->y = max($yy, $y0 + 22) + 4;

        // ---- Usta notu
        $desc = trim((string)($sv['description'] ?? ''));
        $title = trim((string)($sv['title'] ?? ''));
        if ($desc !== '' || $title !== '') {
            $tl = $title !== '' ? $this->wrap($title, $CW - 12, 10.5, 's') : [];
            $dl = $desc !== '' ? $this->wrap($desc, $CW - 12, 9.5, 'r') : [];
            $lh = 5.0;
            // Notu sayfalara bölerek çiz
            $all = array_merge(array_map(fn($l) => [$l, 's', 10.5, 'ink'], $tl), array_map(fn($l) => [$l, 'r', 9.5, 'text'], $dl));
            $first = true;
            while ($all) {
                $this->ensure($first ? 24 : 16);
                $space = self::BOTTOM - $this->y - ($first ? 13 : 8) - 5;
                $n = max(1, min(count($all), (int)floor($space / $lh)));
                $chunk = array_splice($all, 0, $n);
                $h = ($first ? 12 : 6) + count($chunk) * $lh + 4;
                $this->round($M, $this->y, $CW, $h, 3, 'soft');
                $ty = $this->y + 7;
                if ($first) { $this->text($M + 6, $ty, 'YAPILAN İŞLEMLER & USTA NOTU', 8.5, 'b', 'acc'); $ty += 6.5; }
                foreach ($chunk as [$l, $w, $pt, $col]) { $this->text($M + 6, $ty, $l, $pt, $w, $col); $ty += $lh; }
                $this->y += $h + 4;
                $first = false;
            }
        }

        // ---- Alt bilgi (son sayfanın altı)
        $note = 'Bu form, aracınıza yapılan bakım ve onarım işlemleri hakkında bilgilendirme amacıyla hazırlanmıştır. '
              . 'Aracınızın tüm servis geçmişini plakanızla ' . ($siteUrl ?: 'sitemiz') . ' üzerinden sorgulayabilirsiniz.';
        $this->footerBlock('ARAÇ BİLGİLENDİRME FORMU', $note, 'Form No', 'ARB-F-' . str_pad((string)(int)$sv['id'], 6, '0', STR_PAD_LEFT), $shop);

        $this->finishPage();
        return $this->buildPdf('Araç Bilgilendirme Formu - ' . $plate);
    }

    private function tl(float $n, bool $sign = false): string
    {
        $s = '₺' . number_format(abs($n), 2, ',', '.');
        if ($n < 0) return '−' . $s;
        return ($sign ? '+' : '') . $s;
    }

    /**
     * Aylık Finans Raporu
     * $d: month, label, range, gelir, gider, net, balance, gelir_n, gider_n, prev_net, vat_in, fixed_total, pay[], rows[]
     */
    public function renderFinance(array $shop, array $d, string $siteUrl = ''): string
    {
        $M = self::M; $R = 210 - $M; $CW = $R - $M;
        $this->hdr = ['shop' => $shop['shop_name'] ?? 'ARBEN AUTO', 'label' => 'Finans Raporu · ' . $d['label']];
        $this->newPage(true);

        // ---- Üst kısım
        $y = $this->brandHeader($shop, 'HAZIRLAYAN');
        $y += 4;
        $this->text($M, $y, 'RAPOR KAPSAMI', 8.5, 'b', 'acc'); $y += 5;
        $this->text($M, $y, 'Kasa giriş ve çıkışlarının aylık özeti', 9.5, 's', 'ink'); $y += 4.6;
        $this->text($M, $y, $d['gelir_n'] . ' gelir · ' . $d['gider_n'] . ' gider hareketi', 9, 'r', 'text'); $y += 4.4;
        $this->text($M, $y, 'Tüm tutarlar KDV dahildir.', 9, 'r', 'text'); $y += 4.4;
        $leftEnd = $y;

        // Sağ: dönem kutusu
        $bx = 122; $by = 50; $bw = $R - $bx;
        $this->box($bx, $by, $bw, 33, 3, 'line', 'soft');
        $this->text($bx + 5, $by + 7.5, 'RAPOR DÖNEMİ', 7.5, 'b', 'acc');
        $this->text($bx + 5, $by + 17, $d['label'], 16, 'b', 'ink');
        $this->text($bx + 5, $by + 22.5, $d['range'], 8.5, 'r', 'muted');
        $this->text($bx + 5, $by + 29.3, 'Net Sonuç:', 9, 's', 'ink');
        $this->text($bx + $bw - 5, $by + 29.3, $this->tl($d['net']), 10.5, 'b', $d['net'] < 0 ? 'red' : 'green', 'R');
        $this->y = max($leftEnd, $by + 33) + 8;

        // ---- Özet kartları
        $gap = 4; $cw = ($CW - 3 * $gap) / 4; $ch = 23;
        $cards = [
            ['TOPLAM GELİR', $this->tl($d['gelir']), 'green', $d['gelir_n'] . ' hareket'],
            ['TOPLAM GİDER', $this->tl($d['gider']), 'red', 'Sabit gider: ' . $this->tl($d['fixed_total'])],
            ['NET KÂR / ZARAR', $this->tl($d['net']), $d['net'] < 0 ? 'red' : 'ink', 'Geçen ay: ' . $this->tl($d['prev_net'])],
            ['KASA BAKİYESİ', $this->tl($d['balance']), 'acc', 'Tüm zamanlar'],
        ];
        foreach ($cards as $i => [$lab, $val, $col, $sub]) {
            $cx = $M + $i * ($cw + $gap);
            $this->box($cx, $this->y, $cw, $ch, 2.5, 'line', 'white');
            $this->rect($cx + 2.5, $this->y + 0.35, $cw - 5, 1, $col === 'ink' ? 'acc' : $col);
            $this->text($cx + 4, $this->y + 7.5, $lab, 7, 'b', 'muted');
            $pt = 13;
            while ($pt > 8 && $this->textWidth($val, $pt, 'b') > $cw - 8) $pt -= 0.5;
            $this->text($cx + 4, $this->y + 15, $val, $pt, 'b', $col);
            $this->text($cx + 4, $this->y + 20, $sub, 7, 'r', 'muted');
        }
        $this->y += $ch + 9;

        // ---- Hareket tablosu
        $this->ensure(30);
        $this->text($M, $this->y, 'GELİR & GİDER HAREKETLERİ', 8.5, 'b', 'acc');
        $this->y += 4;
        $cols = [['Tarih', 0.16, 'C', 'r', 'text'], ['Açıklama', 0.43, 'L', 's', 'ink'], ['Ödeme', 0.19, 'L', 'r', 'text'], ['Tutar', 0.22, 'R', 'b', 'ink']];
        $rows = [];
        foreach ($d['rows'] as $t) {
            $desc = $t['title'] . ($t['party'] !== '' && $t['party'] !== null ? ' — ' . $t['party'] : '');
            if (($t['category'] ?? '') === 'sabit') $desc .= ' (sabit gider)';
            $isIn = $t['tx_type'] === 'gelir';
            $rows[] = [
                date('d.m.Y', strtotime($t['tx_date'])),
                $desc,
                $t['payment_method'] ?: '—',
                ['t' => $isIn ? $this->tl((float)$t['amount'], true) : '−' . $this->tl((float)$t['amount']), 'c' => $isIn ? 'green' : 'red'],
            ];
        }
        if (!$rows) $rows[] = ['—', ['t' => 'Bu dönemde kayıtlı hareket yok.', 'w' => 'r', 'c' => 'muted'], '—', '—'];
        $this->table($M, $CW, $cols, $rows);

        // ---- Alt özet: ödeme dağılımı + toplamlar
        $this->y += 8;
        $lines = max(4, count($d['pay']) + 1);
        $this->ensure(8 + $lines * 5.4);
        $y0 = $this->y;
        $this->text($M, $y0 + 3, 'ÖDEME YÖNTEMİNE GÖRE GELİR', 8.5, 'b', 'acc');
        $yy = $y0 + 9;
        if (!$d['pay']) { $this->text($M, $yy, 'Bu dönemde gelir yok.', 9.5, 'r', 'muted'); $yy += 5.2; }
        foreach ($d['pay'] as $method => $amt) {
            $this->text($M, $yy, ($method ?: 'Belirtilmedi') . ':', 9.5, 's', 'ink');
            $this->text($M + 78, $yy, $this->tl((float)$amt), 9.5, 'r', 'text', 'R');
            $yy += 5.2;
        }
        $rx = $R;
        $tot = [
            ['Toplam Gelir:', $this->tl($d['gelir']), 'r', 10],
            ['Toplam Gider:', '−' . $this->tl($d['gider']), 'r', 10],
            ['Gelirlerdeki KDV:', $this->tl($d['vat_in']), 'r', 10],
        ];
        $ty = $y0 + 3;
        $this->text($rx, $ty, 'DÖNEM TOPLAMI', 8.5, 'b', 'acc', 'R'); $ty += 6.5;
        foreach ($tot as [$k, $v, $w, $pt]) {
            $this->text($rx - 42, $ty, $k, $pt, 's', 'ink', 'R');
            $this->text($rx, $ty, $v, $pt, $w, 'text', 'R');
            $ty += 5.4;
        }
        $this->line($rx - 80, $ty - 2.6, $rx, $ty - 2.6, 'grid', 0.3);
        $ty += 3.2;
        $this->text($rx - 42, $ty, 'Net Kâr / Zarar:', 11.5, 'b', 'ink', 'R');
        $this->text($rx, $ty, $this->tl($d['net']), 11.5, 'b', $d['net'] < 0 ? 'red' : 'green', 'R');
        $this->y = max($yy, $ty) + 6;

        // ---- Alt bilgi
        $note = 'Bu rapor, ' . $d['label'] . ' dönemine ait kasa giriş ve çıkışlarının özetidir. Tutarlar KDV dahildir; '
              . 'kayıtlar ' . ($shop['shop_name'] ?? 'ARBEN AUTO') . ' yönetim panelindeki verilerden otomatik oluşturulmuştur.';
        $this->footerBlock('FİNANS RAPORU', $note, 'Rapor No', 'FR-' . str_replace('-', '', $d['month']), $shop);

        $this->finishPage();
        return $this->buildPdf('Finans Raporu - ' . $d['label']);
    }

    private function table(float $x, float $w, array $cols, array $rows): void
    {
        $pad = 4; $lh = 4.6; $hh = 10.5;
        $colX = []; $cx = $x;
        foreach ($cols as $cdef) { $colX[] = [$cx, $w * $cdef[1]]; $cx += $w * $cdef[1]; }
        $drawHeader = function () use ($cols, $colX, $x, $w, $hh) {
            $this->rect($x, $this->y, $w, $hh, 'soft');
            foreach ($cols as $i => $cdef) {
                $label = $cdef[0];
                [$cx, $cw] = $colX[$i];
                $this->text($cx + $cw / 2, $this->y + 6.9, $label, 10, 'b', 'ink', 'C');
                if ($i > 0) $this->line($cx, $this->y, $cx, $this->y + $hh, 'line', 0.3);
            }
            $this->line($x, $this->y, $x + $w, $this->y, 'line', 0.35);
            $this->line($x, $this->y + $hh, $x + $w, $this->y + $hh, 'line', 0.35);
            $this->line($x, $this->y, $x, $this->y + $hh, 'line', 0.35);
            $this->line($x + $w, $this->y, $x + $w, $this->y + $hh, 'line', 0.35);
            $this->y += $hh;
        };
        $this->ensure($hh + 14);
        $drawHeader();
        foreach ($rows as $r) {
            $cells = []; $styles = [];
            foreach ($r as $i => $val) {
                [$cx, $cw] = $colX[$i];
                $al = $cols[$i][2] ?? 'L'; $wt = $cols[$i][3] ?? 'r'; $co = $cols[$i][4] ?? 'text';
                if (is_array($val)) { $wt = $val['w'] ?? $wt; $co = $val['c'] ?? $co; $val = $val['t'] ?? ''; }
                $styles[] = [$al, $wt, $co];
                $cells[] = $this->wrap((string)$val, $cw - 2 * $pad, 9.5, $wt);
            }
            $n = max(array_map('count', $cells));
            $rh = max(9.5, $n * $lh + 5.2);
            if ($this->y + $rh > self::BOTTOM) { $this->newPage(); $drawHeader(); }
            foreach ($cells as $i => $lines) {
                [$cx, $cw] = $colX[$i];
                [$al, $wt, $co] = $styles[$i];
                $ty = $this->y + ($rh - count($lines) * $lh) / 2 + 3.5;
                foreach ($lines as $ln) {
                    $tx = $al === 'C' ? $cx + $cw / 2 : ($al === 'R' ? $cx + $cw - $pad : $cx + $pad);
                    $this->text($tx, $ty, $ln, 9.5, $wt, $co, $al);
                    $ty += $lh;
                }
                if ($i > 0) $this->line($cx, $this->y, $cx, $this->y + $rh, 'line', 0.3);
            }
            $this->line($x, $this->y, $x, $this->y + $rh, 'line', 0.35);
            $this->line($x + $w, $this->y, $x + $w, $this->y + $rh, 'line', 0.35);
            $this->line($x, $this->y + $rh, $x + $w, $this->y + $rh, 'line', 0.35);
            $this->y += $rh;
        }
    }

    private function qty(float $q): string
    {
        return fmod($q, 1.0) === 0.0 ? (string)(int)$q : rtrim(rtrim(number_format($q, 2, ',', '.'), '0'), ',');
    }
    private function dateTr(string $d): string
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $d, $m)) return '';
        $aylar = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
        return (int)$m[3] . ' ' . $aylar[(int)$m[2] - 1] . ' ' . $m[1];
    }

    // ------------------------------------------------------------------ PDF birleştirme
    private function buildPdf(string $title): string
    {
        $objs = [];
        $n = count($this->pages);
        // 1: Catalog, 2: Pages, 3: Info, sonra her sayfa için 3 nesne (Page, Content, Image)
        $kids = [];
        for ($i = 0; $i < $n; $i++) $kids[] = (4 + $i * 3) . ' 0 R';
        $objs[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objs[2] = "<< /Type /Pages /Count $n /Kids [" . implode(' ', $kids) . "] >>";
        $objs[3] = "<< /Title " . $this->pdfStr($title) . " /Producer (ARBEN AUTO) /CreationDate (D:" . date('YmdHis') . ") >>";
        $wPt = '595.28'; $hPt = '841.89';
        foreach ($this->pages as $i => $jpg) {
            $p = 4 + $i * 3; $cId = $p + 1; $imgId = $p + 2;
            $objs[$p] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 $wPt $hPt] /Resources << /XObject << /Im$i $imgId 0 R >> >> /Contents $cId 0 R >>";
            $stream = "q $wPt 0 0 $hPt 0 0 cm /Im$i Do Q";
            $objs[$cId] = "<< /Length " . strlen($stream) . " >>\nstream\n$stream\nendstream";
            $objs[$imgId] = "<< /Type /XObject /Subtype /Image /Width {$this->W} /Height {$this->H} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length " . strlen($jpg) . " >>\nstream\n" . $jpg . "\nendstream";
        }
        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        ksort($objs);
        foreach ($objs as $id => $body) {
            $offsets[$id] = strlen($out);
            $out .= "$id 0 obj\n$body\nendobj\n";
        }
        $xref = strlen($out);
        $max = max(array_keys($objs));
        $out .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) $out .= sprintf("%010d 00000 n \n", $offsets[$i]);
        $out .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R /Info 3 0 R >>\nstartxref\n$xref\n%%EOF";
        return $out;
    }
    private function pdfStr(string $s): string
    {
        // UTF-16BE metin dizesi (Türkçe karakterler için)
        $u = "\xFE\xFF" . mb_convert_encoding($s, 'UTF-16BE', 'UTF-8');
        return '(' . strtr($u, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']) . ')';
    }
}
