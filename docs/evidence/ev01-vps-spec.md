# EV-01. Spesifikasi VPS (tersanitasi)

Penyedia: Microsoft Azure (Azure for Students) | VM: cc-m03-25832073001 | Region: Australia East
Tanggal pengambilan: 06-11-2026 (nproc, lscpu, free, lsblk, df, ss, ufw), portal Azure 06-11-2026, NSG 09-11-2026. Keluaran mentah: `ev01-output.txt`.

## Hasil terukur
| Item | Nilai | Sumber |
|---|---|---|
| SKU | Standard_B2ats_v2 | Portal Azure (VM, Size), 06-11-2026 |
| vCPU | 2 (`nproc` = 2; `lscpu`: 1 core x 2 thread, AMD EPYC 7763) | ev01-output.txt |
| RAM | 887 MiB terdeteksi OS (nominal 1 GiB); swap 1,0 GiB; terpakai 286 MiB saat idle | `free -h` |
| Disk | OS disk 30 GiB Premium SSD LRS; root 29G, terpakai 3,7 GB (13%); tanpa data disk | Portal Disks, `lsblk`, `df -h /` |
| OS | Ubuntu 24.04.5 LTS (Noble Numbat), kernel 7.0.0-1017-azure | /etc/os-release, login banner |
| IPv4 publik | 20.92.76.50 | Portal; meter biaya mencatat IP publik statis |
| FQDN | oleholeh-garut.australiaeast.cloudapp.azure.com | Lihat ev02-https.md |
| Port listening | TCP 22, 80, 443; lokal 127.0.0.1:8000 (gunicorn M03), 127.0.0.1:2019 (Caddy admin); sejak 21-11-2026 juga 127.0.0.1:8001 (katalog) | `ss -lnt`, `ss -tlnp` |
| Firewall | UFW mengizinkan 22, 80, 443; NSG: default-allow-ssh (1000, TCP/22), Allow-HTTP (1010), Allow-HTTPS-443 (1020) | `ufw status`, portal NSG 09-11-2026 |
| Akses SSH | Kunci Ed25519; `PasswordAuthentication no` (lihat ev-ssh.txt); AllowUsers hanya cloudstudent; fail2ban jail sshd aktif | `sshd -T`, ev-ssh.txt |

## Tabel deviasi (dokumen awal vs terukur)
| Isian | Dokumen awal | Terukur | Status |
|---|---|---|---|
| vCPU | 1 | 2 | Dikoreksi. Satu worker gunicorn tidak sama dengan satu vCPU VM |
| RAM | "1 GiB" | 887 MiB terdeteksi OS | Wajar (overhead OS); perencanaan memakai angka terukur |
| Biaya VM | Tarif berbayar | Meter B2ats v2 tercatat Free (US$0) di Cost analysis | Batas masa gratis belum diverifikasi; skenario berbayar dipertahankan sebagai sensitivitas |

## Sumber katalog penyedia
Microsoft Learn, "Basv2-series sizes" (Azure Virtual Machines), diakses 07-11-2026.

## Sanitasi
Tidak memuat kunci privat, token, atau ID langganan. Pemeriksaan pola UUID pada ev01-output.txt: tidak ada hasil (21-11-2026).
