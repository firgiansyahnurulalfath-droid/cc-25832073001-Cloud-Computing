# EV-07. TCO 12 bulan, kredit, dan budget alert

## Dasar perhitungan
- Kurs JISDOR Rp 18.130/USD (Bank Indonesia, 06-11-2026).
- Tarif bruto B2ats_v2 Linux Australia East: sekitar US$0,0119/jam (US$8,69/bulan), sumber azurespeed.com, diverifikasi ulang di Azure Pricing Calculator.
- Meter VM tercatat "B2ats v2 - Free" (US$0). Biaya berjalan hanya disk P4 LRS dan IP publik statis. Batas masa gratis belum diverifikasi, sehingga skenario VM berbayar dipakai sebagai sensitivitas.

## Register biaya (12 bulan)
| Komponen | Nilai |
|---|---|
| VPS (US$8,52/bulan x 12 = US$102,24) | Rp 1.853.611 |
| Domain (DNS name label Azure) | Rp 0 |
| Backup off-site (Google Drive 15 GB, egress Azure 100 GB gratis) | Rp 0 |
| Kontingensi 10% | Rp 185.361 |
| Kas bruto total | Rp 2.038.972 |
| Tenaga pengembangan 60 jam x Rp 25.000 (nonkas) | Rp 1.500.000 |
| Maintenance 24 jam x Rp 25.000 (nonkas) | Rp 600.000 |
| **Total TCO** | **Rp 4.138.972** |
| Sensitivitas VM berbayar (US$17,21/bulan) | Rp 6.218.628 |

## Kredit dan biaya aktual
| Tanggal | Data | Sumber |
|---|---|---|
| 09-11-2026 | Biaya berjalan US$6,55 (Oktober parsial US$4,16, November 1-9 US$2,39); sisa kredit US$93 dari US$100 | Cost analysis, Education Overview |
| 21-11-2026 | November 2026: US$6,31, forecast US$8,86; Storage US$3,75, Virtual Network US$2,56, Bandwidth US$0,00, Virtual Machines US$0,00 | Cost analysis (langganan) |
| 21-11-2026 | Kredit tersedia US$90 dari US$100; berlaku sampai 14-10-2027 (327 hari) | Education Overview |

Angka antarhalaman berbeda tipis (budget US$6,29; Cost analysis US$6,31; Education US$6,60), kemungkinan karena waktu pembaruan data; belum diselidiki. Forecast US$8,86/bulan sedikit di atas asumsi US$8,52; bila laju itu berlanjut, sisa kredit sekitar US$90 bertahan sekitar 10 bulan.

## Budget alert
`budget-cloud-bulanan` (scope langganan Azure for Students): US$15 per bulan, reset bulanan, dibuat 01-11-2026, berlaku sampai 31-10-2028. Alert biaya aktual 50% (US$8), 75% (US$11), 90% (US$14), penerima email. Terverifikasi di portal 21-11-2026.

## Keputusan stop atau upgrade
Hentikan VM bila sisa kredit < US$10; keputusan lanjut berbayar atau berhenti diambil sebelum kredit habis (dokumen §10.5, risiko R12).

## Belum ada di repo
Tangkapan layar portal tersanitasi (Cost analysis, Budgets, Education).
