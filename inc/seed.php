<?php
/**
 * Örnek (demo) veriler. Sadece config.php'de seed_demo = true iken, ilk kurulumda bir kez çalışır.
 */
if (!defined('ARBEN')) { http_response_code(403); exit; }

function seed_demo(PDO $pdo): void {
    mt_srand(2026);
    $now = now();
    $d = fn(int $daysAgo) => date('Y-m-d', strtotime("-$daysAgo days"));

    $pdo->beginTransaction();
    try {
        // ---------- ÜRÜNLER ----------
        $products = [
            // ad, sku, kategori, marka, stok, min, birim, alış, satış, raf
            ['Castrol Edge 5W-30 LL (1L)', 'CAS-5W30-1', 'Motor Yağı', 'Castrol', 46, 20, 'Litre', 310, 420, 'A-01'],
            ['Mobil 1 ESP 5W-30 (1L)', 'MOB-ESP-1', 'Motor Yağı', 'Mobil', 6, 15, 'Litre', 330, 450, 'A-02'],
            ['Elf Tranself 75W-80 Şanzıman Yağı', 'ELF-7580', 'Şanzıman Yağı', 'Elf', 9, 4, 'Litre', 380, 520, 'A-03'],
            ['Mann Yağ Filtresi HU 7020 z', 'MANN-HU7020', 'Filtre', 'Mann', 18, 8, 'Adet', 240, 360, 'B-01'],
            ['Bosch Hava Filtresi F026400', 'BSH-F0264', 'Filtre', 'Bosch', 3, 6, 'Adet', 280, 410, 'B-02'],
            ['Mann Karbonlu Polen Filtresi', 'MANN-CUK26', 'Filtre', 'Mann', 12, 6, 'Adet', 310, 450, 'B-03'],
            ['Bosch Mazot Filtresi', 'BSH-F026402', 'Filtre', 'Bosch', 2, 5, 'Adet', 390, 560, 'B-04'],
            ['Brembo Ön Fren Balatası P85126', 'BRM-P85126', 'Fren Sistemi', 'Brembo', 8, 4, 'Takım', 1450, 2100, 'C-01'],
            ['Brembo Ön Fren Diski (Çift)', 'BRM-09A', 'Fren Sistemi', 'Brembo', 4, 2, 'Takım', 3200, 4400, 'C-02'],
            ['Textar Arka Balata', 'TXT-2420', 'Fren Sistemi', 'Textar', 1, 3, 'Takım', 980, 1450, 'C-03'],
            ['Contitech Triger Kayış Seti', 'CT-1028K1', 'Motor Parçaları', 'Contitech', 5, 2, 'Set', 3800, 5200, 'D-01'],
            ['Continental V Kayışı 6PK1070', 'CT-6PK1070', 'Motor Parçaları', 'Continental', 7, 3, 'Adet', 420, 640, 'D-02'],
            ['Luk Debriyaj Seti (Baskı/Balata/Bilye)', 'LUK-624', 'Şanzıman', 'Luk', 2, 1, 'Set', 7400, 9800, 'D-03'],
            ['NGK Buji (Iridium)', 'NGK-ILZKR7', 'Ateşleme', 'NGK', 24, 8, 'Adet', 290, 420, 'E-01'],
            ['Bosch Ateşleme Bobini', 'BSH-0221', 'Ateşleme', 'Bosch', 0, 2, 'Adet', 1650, 2300, 'E-02'],
            ['Varta Akü 72Ah', 'VRT-E43', 'Elektrik', 'Varta', 3, 2, 'Adet', 3900, 5100, 'F-01'],
            ['Lemförder Ön Salıncak Burcu', 'LMF-3418', 'Yürür Aksam', 'Lemförder', 6, 4, 'Adet', 690, 980, 'G-01'],
            ['Sachs Ön Amortisör', 'SCH-315', 'Yürür Aksam', 'Sachs', 4, 2, 'Adet', 2600, 3500, 'G-02'],
            ['Antifriz G12 (Konsantre 1.5L)', 'ANT-G12', 'Sıvılar', 'Motul', 14, 6, 'Adet', 260, 380, 'H-01'],
            ['DOT 4 Fren Hidroliği (1L)', 'DOT4-1', 'Sıvılar', 'Bosch', 5, 6, 'Adet', 220, 340, 'H-02'],
            ['Silikon Turbo Hortumu', 'TRB-H-SIL', 'Turbo', 'Febi', 3, 2, 'Adet', 1250, 1850, 'D-04'],
            ['Corteco Krank Arka Keçesi', 'CRT-12016', 'Motor Parçaları', 'Corteco', 5, 2, 'Adet', 540, 790, 'D-05'],
        ];
        $st = $pdo->prepare('INSERT INTO products (name, sku, category, brand, stock, min_stock, unit, buy_price, sell_price, shelf, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
        $pid = [];
        foreach ($products as $p) {
            $st->execute([...$p, $now, $now]);
            $pid[$p[1]] = (int)$pdo->lastInsertId();
        }

        // ---------- MÜŞTERİLER & ARAÇLAR ----------
        $vehicles = [
            // plaka, müşteri, tel, marka, model, yıl, donanım, şasi, renk
            ['34ARB1984', 'Mehmet Yılmaz', '05550000001', 'Volkswagen', 'Passat 2.0 TDI', 2021, 'Highline DSG · 150 HP', 'WVWZZZ3CZME123448', 'Siyah'],
            ['06VR582', 'Ahmet Demir', '05550000002', 'BMW', '320d F30', 2016, 'M Sport Line', 'WBA8E1105GK2345671', 'Beyaz'],
            ['35KB910', 'Murat Kaya', '05550000003', 'Renault', 'Megane 1.5 dCi', 2019, 'Icon EDC', 'VF1RFB00X62345678', 'Gri'],
            ['34TAZ44', 'Selim Kartoğlu', '05550000004', 'Toyota', 'Corolla 1.6', 2021, 'Vision · VVT-i', 'NMTBZ3BE20R123456', 'Kırmızı'],
            ['06ARB551', 'Deniz Yılmaz (Filo)', '05550000005', 'Renault', 'Megane IV 1.5 dCi', 2020, 'Touch', 'VF1RFB00563456789', 'Beyaz'],
            ['35DGR92', 'Arda Çetinkaya', '05550000006', 'Ford', 'Focus 1.5 EcoBlue', 2020, 'Titanium', 'WF0NXXGCHNLA12345', 'Mavi'],
            ['34ARB882', 'Mert Vural', '05550000007', 'BMW', '320i', 2019, 'M Sport', 'WBA5R1103KAK45678', 'Siyah'],
            ['34ERE55', 'Ceren Yıldız', '05550000008', 'Mercedes-Benz', 'C200', 2018, 'AMG Line', 'WDD2050421R345678', 'Gümüş'],
            ['35KSK412', 'Kerem Aksoy', '05550000009', 'Audi', 'A6 2.0 TDI', 2017, 'Design', 'WAUZZZ4G7HN012345', 'Lacivert'],
            ['16BRS207', 'Elif Şahin', '05550000010', 'Fiat', 'Egea 1.4', 2022, 'Urban', 'ZFA35600006J12345', 'Beyaz'],
            ['34MRT77', 'Hakan Öztürk', '05550000011', 'Hyundai', 'i20 1.4 MPI', 2021, 'Elite', 'NLHBM51BAMZ123456', 'Kırmızı'],
            ['41KCL300', 'Zeynep Arslan', '05550000012', 'Skoda', 'Octavia 1.5 TSI', 2021, 'Premium', 'TMBJR7NX3MY123456', 'Gri'],
        ];
        $stC = $pdo->prepare('INSERT INTO customers (name, phone, created_at) VALUES (?,?,?)');
        $stV = $pdo->prepare('INSERT INTO vehicles (plate, customer_id, brand, model, model_year, variant, vin, color, current_km, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,0,?,?)');
        $vid = [];
        foreach ($vehicles as $i => $v) {
            $created = $d(max(1, 210 - $i * 19)) . ' 10:00:00';
            $stC->execute([$v[1], $v[2], $created]);
            $cid = (int)$pdo->lastInsertId();
            $stV->execute([$v[0], $cid, $v[3], $v[4], $v[5], $v[6], $v[7], $v[8], $created, $created]);
            $vid[$v[0]] = ['id' => (int)$pdo->lastInsertId(), 'customer' => $v[1]];
        }

        // ---------- SERVİS KAYITLARI ----------
        // plaka, gün önce, km, tür, başlık, açıklama, usta, durum, tutar, ödeme, sonraki km, garanti, [parçalar: [ad, detay, sku|null, adet]]
        $services = [
            ['34ARB1984', 640, 115000, 'Yürür Aksam & Mekanik', 'Ön takım revizyonu', 'Müşteri ön takım lokurtu şikayetiyle başvurdu. Alt salıncak burçlarında yıpranma tespit edilerek orijinal Lemförder yedek parçalar ile yenilendi. Rot ayarı yapıldı.', 'Murat A.', 'teslim_edildi', 6900, 'Kredi Kartı', null, '1 Yıl Parça Garantisi', [
                ['Lazer Destekli 3D Rot Ayarı', 'Ön ve arka kamber/kaster kalibrasyonu', null, 1],
                ['Ön Salıncak Burçları (Çift)', 'Lemförder ağır hizmet tipi', 'LMF-3418', 2],
            ]],
            ['34ARB1984', 405, 128300, 'Periyodik Bakım', 'Periyodik bakım', 'Standart yağ ve filtre değişimleri gerçekleştirildi. Fren hidroliği sıvısı nem testi yapıldı, değerler nominal aralıkta gözlemlendi.', 'Serdar K.', 'teslim_edildi', 7450, 'Nakit', 143300, '', [
                ['Mobil 1 ESP 5W-30', 'Motor yağı dolumu (5 L)', 'MOB-ESP-1', 5],
                ['Yağ & Mazot Filtresi', 'Bosch OEM serisi', 'BSH-F026402', 1],
                ['Hava & Polen Filtresi', 'Kabin temizliği dahil', 'MANN-CUK26', 1],
            ]],
            ['34ARB1984', 2, 142500, 'Ağır Bakım', '140.000 km ağır bakım', '140.000 KM üretici protokolü gereğince triger & V kayış grubu, frenleme donanımları ve tam sentetik yağ filtre revizyonu eksiksiz tamamlanmıştır. 42 nokta güvenlik ve elektronik testi geçti.', 'Ahmet Usta', 'teslim_edildi', 14250, 'Kredi Kartı', 155000, '1 Yıl / 20.000 KM Parça Garantisi', [
                ['Castrol Edge 5W-30 LL', 'Motor yağı (5 Litre) · VW 507.00 onaylı', 'CAS-5W30-1', 5],
                ['Yağ Filtresi', 'Mann Filter HU 7020 z · Orijinal conta', 'MANN-HU7020', 1],
                ['Hava Filtresi', 'Bosch orijinal', 'BSH-F0264', 1],
                ['Karbonlu Polen Filtresi', 'Anti-alerjik biyofonksiyonel katmanlı', 'MANN-CUK26', 1],
                ['Ön Fren Balata Takımı', 'Brembo P 85 126 · Aşınma sensörlü', 'BRM-P85126', 1],
                ['V Kayışı ve Gergi Rulmanı', 'Continental Multi-V Kit 6PK1070', 'CT-6PK1070', 1],
                ['Triger Kayış Kiti', 'Contitech', 'CT-1028K1', 1],
            ]],
            ['06VR582', 150, 161000, 'Periyodik Bakım', 'Periyodik bakım', 'Yağ, yağ filtresi ve hava filtresi değiştirildi. Akü testi yapıldı.', 'Hasan Usta', 'teslim_edildi', 6200, 'Havale / EFT', null, '', [
                ['Castrol Edge 5W-30 LL', 'Motor yağı (5 L)', 'CAS-5W30-1', 5],
                ['Yağ Filtresi', 'Mann HU 7020 z', 'MANN-HU7020', 1],
            ]],
            ['06VR582', 9, 168200, 'Turbo & Dizel', 'Aşırı duman ve çekiş düşüklüğü giderildi', 'Turbo hortumu ve intercooler kaçağı onarıldı, DPF temizliği yapıldı. Basınç sensörleri kalibre edildi, partikül filtre doluluk oranı %4 seviyesine indirildi.', 'Murat Usta', 'teslim_edildi', 9800, 'Havale / EFT', 183000, '6 Ay İşçilik Garantisi', [
                ['Silikon Takviyeli Turbo Hortumu', '', 'TRB-H-SIL', 1],
                ['İntercooler O-Ring & Kelepçe Seti', '', null, 1],
                ['DPF Kimyasal Yıkama Kiti', '', null, 1],
            ]],
            ['35KB910', 0, 94100, 'Şanzıman & Debriyaj', 'Debriyaj seti değişimi', 'Debriyaj baskı balata bilye seti yenilendi, kavrama testi yapılıyor. Şanzıman yağı Elf Tranself 75W-80 ile yenilendi. Volan yüzeyi taşlandı.', 'Ali Usta', 'islemde', 11500, '', 109100, '1 Yıl Parça Garantisi', [
                ['Luk Debriyaj Seti (Baskı/Balata/Bilye)', '', 'LUK-624', 1],
                ['Elf Tranself 75W-80 Dişli Yağı', '', 'ELF-7580', 2],
                ['Krank Arka Keçesi (Corteco)', '', 'CRT-12016', 1],
            ]],
            ['34TAZ44', 1, 42150, 'Periyodik Bakım', 'Periyodik bakım + balata değişimi', 'Yağ ve filtreler değiştirildi, ön balatalar yenilendi.', 'Kemal Usta', 'teslim_edildi', 7850, 'Kredi Kartı', 57150, '', [
                ['Castrol Edge 5W-30 LL', '4 Litre', 'CAS-5W30-1', 4],
                ['Yağ Filtresi', '', 'MANN-HU7020', 1],
                ['Ön Fren Balatası', 'Brembo', 'BRM-P85126', 1],
            ]],
            ['06ARB551', 0, 118400, 'Ağır Bakım', 'Triger seti & devirdaim değişimi', 'Triger seti ve devirdaim pompası değişiyor. Antifriz yenilenecek.', 'Hasan K.', 'islemde', 16400, '', 178400, '', [
                ['Triger Kayış Kiti', 'Contitech', 'CT-1028K1', 1],
                ['Antifriz G12', '', 'ANT-G12', 3],
            ]],
            ['35DGR92', 1, 76300, 'Yürür Aksam & Mekanik', 'Ön takım revizyonu, rot ayarı', 'Ön amortisörler ve salıncak burçları değiştirildi, rot balans yapıldı.', 'Ahmet Usta', 'odeme_bekliyor', 9200, '', null, '', [
                ['Ön Amortisör', 'Sachs', 'SCH-315', 2],
                ['Rot Ayarı', '', null, 1],
            ]],
            ['34ARB882', 0, 63890, 'Fren Sistemi', 'Fren diski & kaliper değişimi', 'Ön diskler ve sol ön kaliper değişecek. Kaliper parçası bekleniyor.', 'Ahmet Usta', 'parca_bekliyor', 24350, '', null, '', [
                ['Ön Fren Diski (Çift)', 'Brembo', 'BRM-09A', 1],
                ['DOT 4 Fren Hidroliği', '', 'DOT4-1', 1],
            ]],
            ['34ERE55', 3, 88400, 'Periyodik Bakım', 'Periyodik bakım + yıkama', 'Periyodik bakım yapıldı, araç yıkandı ve teslime hazırlandı.', 'Hasan K.', 'teslim_edildi', 8900, 'Nakit', 103400, '', [
                ['Mobil 1 ESP 5W-30', '6 Litre', 'MOB-ESP-1', 6],
                ['Yağ Filtresi', '', 'MANN-HU7020', 1],
                ['Polen Filtresi', '', 'MANN-CUK26', 1],
            ]],
            ['35KSK412', 0, 134000, 'Şanzıman & Debriyaj', 'Şanzıman kalibrasyonu', 'Şanzıman yazılım kalibrasyonu yapıldı, test sürüşünde.', 'Murat T.', 'islemde', 4800, '', null, '', []],
            ['16BRS207', 38, 31200, 'Periyodik Bakım', 'İlk periyodik bakım', 'Yağ, yağ filtresi, polen filtresi değiştirildi.', 'Serdar K.', 'teslim_edildi', 4650, 'Kredi Kartı', 46200, '', [
                ['Castrol Edge 5W-30 LL', '4 Litre', 'CAS-5W30-1', 4],
                ['Yağ Filtresi', '', 'MANN-HU7020', 1],
            ]],
            ['34MRT77', 64, 45800, 'Elektrik', 'Akü ve buji değişimi', 'Marş zorluğu şikayeti. Akü test sonucu zayıf çıktı, yenilendi. Bujiler değiştirildi.', 'Kemal Usta', 'teslim_edildi', 7600, 'Nakit', null, '2 Yıl Akü Garantisi', [
                ['Varta Akü 72Ah', '', 'VRT-E43', 1],
                ['NGK Iridium Buji', '', 'NGK-ILZKR7', 4],
            ]],
            ['41KCL300', 92, 52300, 'Periyodik Bakım', 'Periyodik bakım', 'Rutin periyodik bakım.', 'Hasan K.', 'teslim_edildi', 5900, 'Kredi Kartı', 67300, '', [
                ['Castrol Edge 5W-30 LL', '5 Litre', 'CAS-5W30-1', 5],
                ['Yağ Filtresi', '', 'MANN-HU7020', 1],
                ['Hava Filtresi', '', 'BSH-F0264', 1],
            ]],
            ['35DGR92', 121, 69800, 'Periyodik Bakım', 'Periyodik bakım', 'Yağ ve filtre değişimi.', 'Ahmet Usta', 'teslim_edildi', 5400, 'Nakit', 84800, '', [
                ['Castrol Edge 5W-30 LL', '5 Litre', 'CAS-5W30-1', 5],
                ['Yağ Filtresi', '', 'MANN-HU7020', 1],
            ]],
            ['34ERE55', 158, 80100, 'Fren Sistemi', 'Arka balata değişimi', 'Arka balatalar değişti, fren hidroliği yenilendi.', 'Serdar K.', 'teslim_edildi', 3900, 'Kredi Kartı', null, '', [
                ['Textar Arka Balata', '', 'TXT-2420', 1],
                ['DOT 4 Fren Hidroliği', '', 'DOT4-1', 1],
            ]],
            ['06ARB551', 176, 104000, 'Elektrik', 'Ateşleme bobini değişimi', 'Motor arıza lambası. 2. silindir bobini arızalı, değiştirildi.', 'Kemal Usta', 'teslim_edildi', 4300, 'Havale / EFT', null, '', [
                ['Bosch Ateşleme Bobini', '', 'BSH-0221', 1],
            ]],
        ];

        $stS = $pdo->prepare('INSERT INTO services (vehicle_id, service_date, km, service_type, title, description, technician, status, total_amount, payment_method, next_service_km, warranty, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $stI = $pdo->prepare('INSERT INTO service_items (service_id, name, detail, product_id, qty) VALUES (?,?,?,?,?)');
        $stT = $pdo->prepare('INSERT INTO transactions (tx_type, title, party, plate, amount, vat_rate, tx_date, tx_time, payment_method, invoice_no, description, category, service_id, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $inv = 900;
        foreach ($services as $s) {
            [$plate, $ago, $km, $type, $title, $desc, $tech, $status, $amount, $pay, $next, $war, $items] = $s;
            $date = $d($ago);
            $v = $vid[$plate];
            $stS->execute([$v['id'], $date, $km, $type, $title, $desc, $tech, $status, $amount, $pay, $next, $war, "$date 09:30:00"]);
            $sid = (int)$pdo->lastInsertId();
            foreach ($items as $it) {
                $stI->execute([$sid, $it[0], $it[1], $it[2] ? ($pid[$it[2]] ?? null) : null, $it[3]]);
            }
            if ($status === 'teslim_edildi') {
                $inv++;
                $time = sprintf('%02d:%02d', mt_rand(9, 18), mt_rand(0, 59));
                $stT->execute(['gelir', $title, $v['customer'], $plate, $amount, 20, $date, $time, $pay, 'ARB-' . date('Y', strtotime($date)) . '-' . str_pad((string)$inv, 5, '0', STR_PAD_LEFT), "$km km — servis tahsilatı", 'normal', $sid, $now]);
                $tid = (int)$pdo->lastInsertId();
                $pdo->prepare('UPDATE services SET transaction_id = ? WHERE id = ?')->execute([$tid, $sid]);
            }
        }

        // Araçların güncel km ve sonraki bakım bilgisini son servisten hesapla
        foreach ($vid as $plate => $v) {
            $st = $pdo->prepare('SELECT km, next_service_km FROM services WHERE vehicle_id = ? ORDER BY service_date DESC, id DESC LIMIT 1');
            $st->execute([$v['id']]);
            $last = $st->fetch();
            if ($last) {
                $pdo->prepare('UPDATE vehicles SET current_km = ?, next_service_km = ? WHERE id = ?')
                    ->execute([$last['km'], $last['next_service_km'], $v['id']]);
            }
        }
        // Örnek: Passat için sonraki bakım tarihi
        $pdo->prepare('UPDATE vehicles SET next_service_date = ? WHERE plate = ?')->execute([date('Y-m-d', strtotime('+5 months')), '34ARB1984']);

        // ---------- SABİT GİDERLER ----------
        $fixed = [
            ['Atölye / Dükkan Kirası', 'Her ayın 1\'i peşin ödeme', 35000, 1],
            ['Personel Maaşları & SGK', '5 Usta + 2 Çırak + Ofis', 85000, 5],
            ['Elektrik & Kompresör', 'Sanayi hattı trifaze tüketim', 14200, 15],
            ['Su & Doğalgaz Isıtma', 'Yıkama peronu & kış ısıtma', 3800, 15],
            ['Muhasebe & Yazılım Lisansı', 'Mali müşavir & arıza teşhis', 2500, 10],
        ];
        $stF = $pdo->prepare('INSERT INTO fixed_expenses (name, description, amount, day_of_month, active, created_at) VALUES (?,?,?,?,1,?)');
        $fid = [];
        foreach ($fixed as $f) { $stF->execute([...$f, $now]); $fid[] = (int)$pdo->lastInsertId(); }

        // Geçmiş 5 ay için sabit giderleri işlenmiş say (bu ay, kullanıcı "Bu ayı işle" ile işleyebilsin)
        $stTF = $pdo->prepare('INSERT INTO transactions (tx_type, title, party, amount, vat_rate, tx_date, tx_time, payment_method, description, category, fixed_expense_id, period, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
        for ($m = 5; $m >= 1; $m--) {
            $ym = date('Y-m', strtotime("first day of -$m month"));
            foreach ($fixed as $i => $f) {
                $day = min($f[3], (int)date('t', strtotime("$ym-01")));
                $stTF->execute(['gider', $f[0], 'Sabit Gider', $f[2], 0, sprintf('%s-%02d', $ym, $day), '09:00', 'Banka Havalesi', $f[1], 'sabit', $fid[$i], $ym, $now]);
            }
        }

        // ---------- EK GELİR / GİDER HAREKETLERİ (son 6 ay) ----------
        $incomes = [
            ['Ağır bakım & mekanik işçilik', 'Mert Nakliyat Filo Hiz.', '06DB4120', 'Banka Havalesi'],
            ['Turbo değişimi', 'Mert Nakliyat Filo Hiz.', '06DB4120', 'Banka Havalesi'],
            ['Akü & şarj dinamosu', 'Ceren Yıldız', '35AL889', 'Nakit'],
            ['Yedek parça satışı', 'Perakende Müşteri', '', 'Kredi Kartı / POS'],
            ['Periyodik bakım', 'Burak Tunç', '34BT221', 'Kredi Kartı / POS'],
            ['Klima gazı dolumu', 'Selin Er', '34SE908', 'Nakit'],
            ['Motor rektefiye işçiliği', 'Yıldız Lojistik', '41YL117', 'Banka Havalesi'],
            ['Rot balans & lastik', 'Perakende Müşteri', '', 'Nakit'],
        ];
        $expenses = [
            ['Fren balata & disk toptan alımı', 'Bosch Otomotiv Yedek Parça', 'Banka Havalesi'],
            ['2x Varil 5W-30 Motor Yağı', 'Castrol Madeni Yağ A.Ş.', 'Kredi Kartı'],
            ['Filtre siparişi', 'Mann Filter Bayi', 'Banka Havalesi'],
            ['Atölye sarf malzemesi', 'Sanayi Hırdavat', 'Nakit'],
            ['Debriyaj seti alımı', 'Luk Yetkili Bayi', 'Banka Havalesi'],
            ['Teşhis cihazı güncellemesi', 'Otomotiv Yazılım Ltd.', 'Kredi Kartı'],
        ];
        // Her ay için gelir artan bir eğilim
        for ($m = 5; $m >= 0; $m--) {
            $ym = date('Y-m', strtotime("first day of -$m month"));
            $maxDay = $m === 0 ? (int)date('j') : (int)date('t', strtotime("$ym-01"));
            $nIn = 15 + (5 - $m) * 2;
            for ($k = 0; $k < $nIn; $k++) {
                $inc = $incomes[mt_rand(0, count($incomes) - 1)];
                $amount = mt_rand(60, 230) * 100 + (5 - $m) * 600;
                $date = sprintf('%s-%02d', $ym, mt_rand(1, max(1, $maxDay)));
                $inv++;
                $stT->execute(['gelir', $inc[0], $inc[1], $inc[2], $amount, 20, $date, sprintf('%02d:%02d', mt_rand(9, 18), mt_rand(0, 59)), $inc[3], 'ARB-' . substr($ym, 0, 4) . '-' . str_pad((string)$inv, 5, '0', STR_PAD_LEFT), '', 'normal', null, $now]);
            }
            $nOut = 4 + mt_rand(0, 2);
            for ($k = 0; $k < $nOut; $k++) {
                $ex = $expenses[mt_rand(0, count($expenses) - 1)];
                $amount = mt_rand(40, 210) * 100;
                $date = sprintf('%s-%02d', $ym, mt_rand(1, max(1, $maxDay)));
                $stT->execute(['gider', $ex[0], $ex[1], '', $amount, 20, $date, sprintf('%02d:%02d', mt_rand(9, 18), mt_rand(0, 59)), $ex[2], strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $ex[1]), 0, 3)) . '-' . mt_rand(10000, 99999), '', 'normal', null, $now]);
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
