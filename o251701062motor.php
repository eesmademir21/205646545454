<?php
declare(strict_types=1);

function adim(array $s, string $a): array {
    if ($s['bitti'] == true) {
        return $s;
    }

    // Öğrenci numarasının son iki hanesi (701010 -> x=0, y=1)
    $x = $s['no'] % 10;
    $y = intdiv($s['no'], 10) % 10;

    // 1. MÜŞTERİ HAMLESİ ('M')
    if ($a == 'M') {
        if ($s['gunluk_musteri'] >= 5) {
            return $s;
        }

        $s['musteri_sira'] = $s['musteri_sira'] + 1;
        $s['gunluk_musteri'] = $s['gunluk_musteri'] + 1;

        $m = musteri($s['no'], $s['musteri_sira']);
        $urun_kodu = $m['urun'];
        $urun_adi = $s['urunler'][$urun_kodu]['ad'];
        $birim_fiyat = $s['urunler'][$urun_kodu]['fiyat'];
        $stok = $s['urunler'][$urun_kodu]['stok'];

        // Öğle yoğunluğu varsa o müşteri 2 adet ister ve yoğunluk sıfırlanır
        $istenen_adet = 1;
        if ($s['yogunluk'] == true) {
            $istenen_adet = 2;
            $s['yogunluk'] = false;
        }

        // Elektrik kesintisi varsa sıcak ürünler (tost, cay, kahve) satılamaz
        $elektrik_engeli = false;
        if ($s['elektrik'] > 0) {
            if ($urun_kodu == 'tost' || $urun_kodu == 'cay' || $urun_kodu == 'kahve') {
                $elektrik_engeli = true;
            }
        }

        // Satış kontrolü
        $satilan_adet = 0;
        if ($elektrik_engeli == false && $stok > 0) {
            if ($istenen_adet == 2 && $stok >= 2 && $m['butce'] >= ($birim_fiyat * 2)) {
                $satilan_adet = 2;
            } elseif ($m['butce'] >= $birim_fiyat) {
                $satilan_adet = 1;
            }
        }

        if ($satilan_adet > 0) {
            $tutar = $birim_fiyat * $satilan_adet;
            $s['kasa'] = $s['kasa'] + $tutar;
            $s['urunler'][$urun_kodu]['stok'] = $stok - $satilan_adet;
            $s['memnuniyet'] = $s['memnuniyet'] + 1;
            if ($s['memnuniyet'] > 100) {
                $s['memnuniyet'] = 100;
            }
            $s['seri'] = $s['seri'] + 1;
            $s['ret_sayac'][$urun_kodu] = 0;
            $s['log'][] = "👤 " . $m['ad'] . " (" . $m['tip'] . ", bütçe " . $m['butce'] . " TL) " . $urun_adi . " istiyor → Satış: " . $satilan_adet . " adet";

            if ($s['seri'] >= 5) {
                $s['memnuniyet'] = $s['memnuniyet'] + 3;
                if ($s['memnuniyet'] > 100) {
                    $s['memnuniyet'] = 100;
                }
                $s['seri'] = 0;
            }
        } else {
            // Satış yok (Ret)
            $s['memnuniyet'] = $s['memnuniyet'] - 3;
            $s['seri'] = 0;
            $s['gunluk_ret'] = $s['gunluk_ret'] + 1;
            $s['ret_sayac'][$urun_kodu] = $s['ret_sayac'][$urun_kodu] + 1;
            $s['log'][] = "👤 " . $m['ad'] . " (" . $m['tip'] . ", bütçe " . $m['butce'] . " TL) " . $urun_adi . " istiyor → Satış yok";

            // Aynı ürün 2 kez reddedilirse fiyat %10 düşer
            if ($s['ret_sayac'][$urun_kodu] >= 2) {
                $s['urunler'][$urun_kodu]['fiyat'] = (int)($s['urunler'][$urun_kodu]['fiyat'] * 0.9);
                $s['ret_sayac'][$urun_kodu] = 0;
            }
        }

        // Elektrik kesintisi sayacını 1 azalt
        if ($s['elektrik'] > 0) {
            $s['elektrik'] = $s['elektrik'] - 1;
        }

        // Olaylar
        $olay_adi = olay($s['no'], $s['musteri_sira']);
        if ($olay_adi == 'elektrik') {
            $s['elektrik'] = 2;
            $s['log'][] = "⚡ Elektrik kesintisi";
        } elseif ($olay_adi == 'yogunluk') {
            $s['yogunluk'] = true;
            $s['log'][] = "👥 Öğle yoğunluğu";
        } elseif ($olay_adi == 'tedarik') {
            if ($s['urunler'][$urun_kodu]['stok'] >= 2) {
                $s['urunler'][$urun_kodu]['stok'] = $s['urunler'][$urun_kodu]['stok'] - 2;
            } elseif ($s['urunler'][$urun_kodu]['stok'] == 1) {
                $s['urunler'][$urun_kodu]['stok'] = 0;
            }
            $s['log'][] = "📦 Tedarik sorunu";
        } elseif ($olay_adi == 'bahsis') {
            $s['kasa'] = $s['kasa'] + 15;
            $s['memnuniyet'] = $s['memnuniyet'] + 3;
            if ($s['memnuniyet'] > 100) {
                $s['memnuniyet'] = 100;
            }
            $s['log'][] = "😊 Memnun müşteri";
        }

        if ($s['memnuniyet'] <= 0 || $s['kasa'] <= 0) {
            $s['bitti'] = true;
            $s['kazandi'] = false;
        }
    }

    // 2. GÜNÜ KAPAT HAMLESİ ('G')
    elseif ($a == 'G') {
        if ($s['gunluk_musteri'] < 5) {
            return $s;
        }

        $gider = 60 + ($s['gunluk_ret'] * 2);
        $s['kasa'] = $s['kasa'] - $gider;

        if ($s['gunluk_ret'] >= 2) {
            $s['memnuniyet'] = $s['memnuniyet'] - 3;
        }

        if ($s['urunler']['tost']['stok'] > 0) {
            $s['urunler']['tost']['stok'] = intdiv($s['urunler']['tost']['stok'], 2);
        }
        if ($s['urunler']['cay']['stok'] >= 4) {
            $s['urunler']['cay']['stok'] = $s['urunler']['cay']['stok'] - 4;
        }

        $s['log'][] = "🌙 Gün " . $s['gun'] . " kapandı";
        $s['gun'] = $s['gun'] + 1;
        $s['gunluk_musteri'] = 0;
        $s['gunluk_ret'] = 0;
        $s['yogunluk'] = false;

        if ($s['kasa'] <= 0 || $s['memnuniyet'] <= 0) {
            $s['bitti'] = true;
            $s['kazandi'] = false;
        } elseif ($s['gun'] > 5) {
            $s['bitti'] = true;
            if ($s['kasa'] >= 1000 && $s['memnuniyet'] >= 70) {
                $s['kazandi'] = true;
            } else {
                $s['kazandi'] = false;
            }
        }
    }

    // 3. TEDARİK HAMLESİ ('T-urun-adet')
    else {
        $parca1 = "";
        $parca2 = "";
        $parca3 = "";
        $tire = 0;
        $uzunluk = strlen($a);

        for ($i = 0; $i < $uzunluk; $i++) {
            if ($a[$i] == '-') {
                $tire = $tire + 1;
            } else {
                if ($tire == 0) {
                    $parca1 = $parca1 . $a[$i];
                } elseif ($tire == 1) {
                    $parca2 = $parca2 . $a[$i];
                } elseif ($tire == 2) {
                    $parca3 = $parca3 . $a[$i];
                }
            }
        }

        if ($parca1 == 'T') {
            $adet = (int)$parca3;
            $birim_fiyat = $s['urunler'][$parca2]['fiyat'];
            $maliyet = $birim_fiyat * $adet;

            if ($s['kasa'] >= $maliyet) {
                $s['kasa'] = $s['kasa'] - $maliyet;
                $s['urunler'][$parca2]['stok'] = $s['urunler'][$parca2]['stok'] + $adet;
                $s['log'][] = "🚚 " . $s['urunler'][$parca2]['ad'] . " tedarik: " . $adet . " adet";
            }
        }
    }

    return $s;
}