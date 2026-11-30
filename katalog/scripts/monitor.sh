#!/usr/bin/env bash
# Rekam CPU, RAM, dan load tiap 5 detik ke berkas log selama uji beban. Hentikan dengan Ctrl+C.
# Pemakaian: scripts/monitor.sh hasil-monitor.txt
out="${1:-monitor.txt}"
echo "waktu | cpu_idle% | mem_dipakai_MiB | swap_dipakai_MiB | load1" | tee "$out"
while true; do
    idle=$(vmstat 1 2 | tail -1 | awk '{print $15}')
    mem=$(free -m | awk '/Mem:/ {print $3}')
    swap=$(free -m | awk '/Swap:/ {print $3}')
    load=$(cut -d' ' -f1 /proc/loadavg)
    echo "$(date +%T) | $idle | $mem | $swap | $load" | tee -a "$out"
    sleep 4
done
