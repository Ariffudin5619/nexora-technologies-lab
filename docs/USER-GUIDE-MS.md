# Panduan pengguna Nexora

1. Dalam PowerShell, jalankan `powershell -ExecutionPolicy Bypass -File scripts/setup-windows.ps1` atau ikut [panduan pemasangan manual](INSTALLATION-WINDOWS.md). Buka http://127.0.0.1:8080.
2. Simpan kata laluan demo yang dijana oleh skrip secara sulit. Pelanggan boleh menggunakan /login atau mendaftar akaun baharu. Pekerja menggunakan /employee/login dan pentadbir menggunakan /admin/login.
3. Dalam portal pelanggan, pilih produk yang ada stok dan masukkannya ke dalam bakul. Isikan alamat penghantaran dan hantar pesanan. Gunakan menu Invoices untuk mencetak atau memuat turun invois contoh. Buka Support tickets untuk menghantar pertanyaan atau membalas kepada pasukan sokongan.
4. Dalam portal pekerja, gunakan Directory untuk mencari rakan sekerja. Hantar permohonan cuti melalui Leave requests dan tandakan tugasan siap dalam Assigned tasks. Pengurus menggunakan Approvals untuk menyemak permohonan kakitangan di bawah seliaan mereka.
5. Pentadbir mengurus katalog, akaun, tiket dan kandungan. Rujuk [panduan pentadbir](ADMIN-GUIDE.md).
6. [Panduan pangkalan data](DATABASE-GUIDE.md) menerangkan cara melihat bilangan rekod, membuat sandaran dan menetapkan semula data. Gunakan kata laluan baharu selepas set semula.
7. Semak log Apache dan storage/logs/application.log. Ikut [panduan penerbitan sumber](../README.md#source-and-deployment) sebelum memuat naik perubahan kod serta [panduan Ubuntu](INSTALLATION-UBUNTU.md) untuk penggunaan pada VM.

Dokumen penilaian untuk penyelia berada dalam docs/assessment.
