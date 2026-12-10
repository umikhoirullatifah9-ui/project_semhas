<?php
/**
 * Skrip Impor Massal Data Anggota Baru (Angkatan 2024, 2025, 2026)
 * sekaligus Pembuatan Akun Login Anggota (username = nama sesuai data, password = nama divisi).
 *
 * Jalankan via CLI:
 *   C:\xampp\php\php.exe database\migrations\import_anggota_baru.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden: CLI execution only.');
}

require_once dirname(__DIR__, 2) . '/config/database.php';

$rawCsv = <<<'CSV'
DIVISI BASKET,,,
,,,
Nama Lengkap,Prodi,Angkatan,Divisi
Samuel rudolf simanjuntak,Teknologi Rekayasa Otomatif,2025,Basket
Kaisar Alfa rouk,Produksi dan Manajemen Industri Perkebunan,2025,Basket
muhammad fadilah asri,Pengelola Perhotelan,2025,Basket
Wahyu Cindy Sepiani,Akuntansi Perpajakan,2025,Basket
MUHAMMAD RIDWAN,Teknologi Rekayasa Otomotif,2025,Basket
sindy sholeha rachmat azzahra,Pengelolaan Konvensi dan Acara,2025,Basket
Naya Rambu Rabbani,Teknologi Rekayasa Perangkat Lunak,2025,Basket
Citra Ayu Lestari,Akuntansi Perpajakan,2025,Basket
SUSILO GADING STIO NOTONEGORO,Teknologi Rekayasa Kontruksi Jalan dan Jembatan,2025,Basket
dewam habibi alhasani,Akuntansi perpajakan ,2025,basket
ghifari azhar,manajemen informatika,2025,basket
frans josep hutabarat ,Teknologi rekayasa otomotif,2025,basket
Muhammad Fadilah Asri,pengelolaan perhotelan,2025,Basket
DIVISI FUTSAL,,,
,,,
Nama Lengkap,Prodi,Angkatan,Divisi
ADE CHANDRA DARMAWAN,Teknologi Rekayasa Perangkat Lunak,2025,Futsal
ADRI RAIDHAHI,PMIP,2025,Futsal
Alzias Gading Pratama,Budidaya Perikanan,2025,Futsal
ARJUAN YANUWAR,Agribisnis Perternakan,2025,Futsal
Bagus Saputra,Agribisnis Pangan,2025,Futsal
Dava Septian,Agribisnis Perternakan,2025,Futsal
DENI,Teknologi Rekayasa Elektronika,2025,Futsal
Dicky Febrian,Teknologi Produksi Tanaman Hortikultura,2025,Futsal
DIFTO ALVIN OKTARIO,Agribisnis Peternakan,2025,Futsal
Dio aditya pratama,Agribisnis Perternakan,2025,Futsal
Dirgahayu Saputra,Teknologi Rekayasa Elektronika,2025,Futsal
Duta DwiTama,Produksi Tanaman Perkebunan,2025,Futsal
DWI YULIANA,Teknologi Pembenihan Ikan,2025,Futsal
FADIL MAHREZZA,Holtikultura,2025,Futsal
fahri iqbal,Produksi dan Manajemen Industri Perkebunan,2025,Futsal
Fahrizal Hendra Pratama,Kimia Terapan,2025,Futsal
Fandika Nugraha,Teknologi Rekayasa Internet,2025,Futsal
FARULIAN,,2025,Futsal
Fauzan Al-Asytar,Akuntansi Bisnis Digital,2025,Futsal
Fitrah Legowo,Teknologi Produksi Ternak,2025,Futsal
GALIH PANGESTU,Teknologi Rekayasa Otomotif,2025,Futsal
Hafiz Al Fahri,Teknologi Produksi Tanaman Pangan,2025,Futsal
HAFIZH NOPRY RAZZAQI,Teknologi Rekayasa Otomotif,2025,Futsal
HILMAN RAMDHAN MAULANA,Teknik Sumberdaya Lahan Lingkungan,2025,Futsal
IGO NOVI KURNIAWAN,Teknologi Rekayasa Elektronika,2025,Futsal
Ilham wisnu ananditya,Teknologi Pembenihan Ikan,2025,Futsal
IRMANSYAH,Pengelolaan Perkebunan Kopi,2025,Futsal
Izzat ali farzandam,Teknologi Rekayasa Internet,2025,Futsal
Ksatria Fajar Perkasa,Teknologi Rekayasa Perangkat Lunak,2025,Futsal
Marshel Triandika,Produksi dan Manajemen Industri Perkebunan,2025,Futsal
Maruli Star Pasaribu,Budidaya Perikanan,2025,Futsal
muhamad bilal,Akuntansi Bisnis Digital,2025,Futsal
MUHAMMAD AL TORISI ABDULLAH,Teknologi Perbenihan,2025,Futsal
MUHAMMAD ANANDA RAMADAN,Teknologi Rekayasa Elektronika,2025,Futsal
MUHAMMAD DAFFA JUNDI ROBBANI,Produksi dan Manajemen Industri Perkebunan,2025,Futsal
MUHAMMAD RAFDEL PERMADA,Akuntansi Bisnis Digital,2025,Futsal
Muhammad Raihan,Teknologi Rekayasa Elektronika,2025,Futsal
obara fareli,Tekproter,2025,Futsal
pasha olanda,Produksi Tanaman Perkebunan,2025,Futsal
Raasiyah Anando Riansyah Putra,Teknologi Rekayasa Konstruksi Jalan dan Jembatan,2025,Futsal
raditya hikmal al farisi,TRKJJ,2025,Futsal
Rafli akbar alhuda,Teknologi Pakan Ternak,2025,Futsal
RAHMAD HIDAYAT,Teknologi Rekayasa Elektronika,2025,Futsal
RAIHAN,Teknologi Pakan Ternak,2025,Futsal
REGI ADICHA PUTRA JAYA,Produksi dan Manajemen Industri Perkebunan,2025,Futsal
rian afriansyah,Teknologi Rekayasa Otomotif,2025,Futsal
Ridho Bima Sakti,Teknologi Produksi Ternak,2025,Futsal
RIFAL AQIL YULIAN,Agribisnis Perternakan,2025,Futsal
riqi abdillah,Peternakan,2025,Futsal
Rizka Julinar,Kimia Terapan,2025,Futsal
SIRAJ ZAKIY AL MUZAMBI,Teknologi Pakan Ternak,2025,Futsal
Sultan tarado,MI,2025,Futsal
Thomas Herbintang,Perikanan Tangkap,2025/2026,Futsal
Toga Zanroin Binediktus Siregar,Teknologi Rekayasa Elektronika,2025,Futsal
Tyas Ramadhan pamungkas,Pengelolaan Perkebunan Kopi,2025,Futsal
Vanesha Febriyanti,Produksi dan Manajemen Industri Perkebunan,2025,Futsal
Veto Reginald,Agribisnis Perternakan,2025,Futsal
Vigo nusantara,Teknologi Perbenihan,2025,Futsal
Yoga Bagus Pratama,Teknologi Rekayasa Elektronika,2025,Futsal
Zaki zainul rahman,Produksi Tanaman Perkebunan,2025,Futsal
Zulfikar Al Fattah,Teknologi Rekayasa Kimia Industri,2025,Futsal
M. Aji Saputra,Teknologi pembenihan ikan ,2025,Futsal
Alza Alfa Rizki,,2025,FUTSAL
DIVISI BADMINTON,,
,,
Nama Lengkap,Prodi,Divisi
Aby Pratama Putra,,Badminton
Aditya ramdhani,Produksi dan Manajemen Industri Perkebunan,Badminton
Afnan Al farizi Wilan,PTK,Badminton
anggun novianti,Akuntansi Perpajakan,Badminton
annisa balqis ramadhani,Agribisnis Pangan,Badminton
Ariel Sapta putra,Teknologi Pembenihan Ikan,Badminton
Bagas Kurniawan,Teknologi Rekayasa Otomotif,Badminton
Cahya silmaini fathonah,Teknologi Produksi Ternak,Badminton
Cici Dwihidayat,,Badminton
Damarjati Gegana Al Farits ,Teknologi Rekayasa Perangkat Lunak,Badminton
Daniel hamonangan napitupulu,Produksi Tanaman Perkebunan,Badminton
Danish ara safina,Teknologi Rekayasa Perangkat Lunak,Badminton
Dea Ayu Pratiwi,Akuntansi Perpajakan,Badminton
dela oktavia,Teknologi Produksi Tanaman Pangan,Badminton
Desma Yoga,,Badminton
DINDA RAHAYU,Teknik Sumberdaya Lahan dan Lingkungan,Badminton
Eka Putri Ramadhani,,Badminton
EKI NOVIA SUGIARTI,Mekanisasi Pertanian,Badminton
Ellen Ruti Afrida,,Badminton
Febri Widiane,Teknologi Rekayasa Perangkat Lunak,Badminton
Fika Maharani Ramadhon,Produksi Tanaman Perkebunan,Badminton
I wayan bagus galih widana,Teknologi Rekayasa Konstruksi Jalan dan Jembatan,Badminton
Indah Nada Sfitri,,Badminton
Kalista Megawati,,Badminton
M. Ilham,,Badminton
Maharani zahra juliana zulfa,Teknologi Perbenihan,Badminton
Meisha Faula,,Badminton
Muhammad Alif,,Badminton
Muhammad Gazi Al-Gifahri,,Badminton
Muhammad hiqmal alramzani ,Teknologi Rekayasa Perangkat Lunak,Badminton
Nadine Olivia Candra Putri,,Badminton
Neli Isnaini,,Badminton
Noval Ardi Pratama,Teknologi Pakan Ternak,Badminton
paola destiny lumban gaol,Produksi Tanaman Perkebunan,Badminton
Pido Aditia,,Badminton
pitri yani,Teknologi Perbenihan,Badminton
Radyt dzaky pratama,Manajemen Informatika,Badminton
Rossiana Niken Puspita Utami,,Badminton
Royhan Danuarta,Teknologi Pembenihan Ikan,Badminton
salsabila,Agribisnis Pangan,Badminton
Selvi Ramadhani,,Badminton
Shofia Ayu Azizah,Teknologi Perbenihan,Badminton
Siti Muntamah,Perjalanan Wisata,Badminton
Sonif Idris,,Badminton
Susanti Saputri,Teknologi Rekayasa Konstruksi Jalan dan Jembatan,Badminton
Triana Dewi Istamar,,Badminton
Veronika Permata Sari,,Badminton
Yazier Harista,,Badminton
Yunita,Teknologi Rekayasa Perangkat Lunak,Badminton
YUZA RAMADHAN,Teknologi Produksi Tanaman Hortikultura,Badminton
ZAHARA RAMADANI,Ekonomi dan Bisnis,Badminton
Zahra Khairunnisa Ikasari,Teknologi Rekayasa Perangkat Lunak,Badminton
Zahrotus Shita,Agribisnis Pangan,Badminton
Nabila Deswita Adha,Akutansi perpajakan,Badminton
Rini Anggraini Siregar,Produksi manajemen industri perkebunan ,Badminton
Bella Agustin Wulandari,Pengelolaan Agribisnis,Badminton
Indi Daniati,Pengelolaan Agribisnis,Badminton
Luna Tiastati,pengelolaan agribisnis,Badminton
Hana Aqila Ramadani,Agribisnis pangan,Badminton
Indah Lusiana ,Agribisnis pangan ,Badminton
Qannetha Nindy Elsya,AGRIBISNIS PANGAN,Badminton
Ratri Maherwari ,Agribisnis Pangan ,Badminton
Dona Kharisma ,Pengelolaan Perhotelan ,Badminton
Muhammad Rava Fadillah ,Pengelolaan perhotelan ,Badminton
Rakan Thoriq Mu'Afa,Pengelolaan perhotelan,Badminton
Chantika Niati ,Pengelolaan Perhotelan ,Badminton
Dinda Ayu Maharani,Pengelolaan Perhotelan,Badminton
Yance Yulita Putri S.,Pengelolaan Perhotelan,Badminton
Farhan Habi Permadi,English for Business and Professional Communication,Badminton
Salsabilla Putri Ramadhani ,bahasa inggris untuk komunikasi bisnis dan profesional ,Badminton
Zahra Putri Umairah Harahap,Bahasa inggris untuk komunikasi bisnis dan profesional ,Badminton
Muhammad Radhitya Ramadhan ,MANAJEMEN INFORMATIKA ,Badminton
Naya Rambu Rabbani,Teknologi Rekayasa Perangkat Lunak,Badminton
DIVISI VOLLY,,
,,
Nama Lengkap,Prodi,Divisi
Khoiru Fahrizal,Pengelolaan Agribisnis,Volly
Andre Ismar Seniosa,Teknologi Perbenihan,Volly
Astrid Mutia Rahmadani,Produksi Tanaman Perkebunan,Volly
ALDIANSYAH MAULANA,Produksi Manajemen Industri Perkebuan,Volly
Revaliza Andika,Pengelolaan Perkebunan Kopi,Volly
Febbi Andini,Kimia Terapan,Volly
Achmad Maisur Afnan Niami,Teknologi Rekayasa Perangkat Lunak,Volly
Mughni dewi ashira,Teknologi Pembenihan Ikan,Volly
Isma safitri,Pengelolaan Agribisnis,Volly
Dinda hafidzah,Teknologi Produksi Tanaman Hortikultura,Volly
ROSA WIJAYA,Agribisnis Pangan,Volly
Putri Dana rismawati,Perhotelan,Volly
Fahturahman indra Al fatir,Teknologi Rekayasa Otomotif,Volly
Renaldy Parizlian Ardana,PTK,Volly
Rosa Amalia ,TSL,Volly
Muhammad Edo Pratama,Mekanisasi Pertanian,Volly
Marifatul Khasma Kusniah ,Produksi Tanaman Perkebunan ,Volly
Afifah Nur Jannah ,Produksi Tanaman Perkebunan ,Volly
Tasya Ananda Jaya ,Produksi Tanaman Perkebunan ,Volly
Via Marselina,Agribisnis Pangan,Volly
DIVISI CATUR,,,
,,,
Nama Lengkap,Prodi,Divisi,Lolos
alfindo ahmad akbar,Teknik Rekayasa Otomotif,Catur,LOLOS
PARIS GHOPAR ISMAIL,Agribisnis Perternakan,Catur,LOLOS
Seno Aji Permana,Teknologi Pembenihan Ikan,Catur,LOLOS
M. SYUJA,Akuntansi Bisnis Digital,Catur,LOLOS
Ahmad Azka Al Farid,Bahasa Inggris untuk Komunikasi Bisnis dan Profesional (Bispro),Catur,LOLOS
Rosa Asy Syifa,TPTP,Catur,LOLOS
DIVISI TENIS MEJA,,
,,
Nama Lengkap,Prodi,Divisi
Debora Marthavina Runtuboy,Teknologi Produksi Tanaman Hortikultura,Tenis Meja
M. Baraa Alfarishi Maulana,Teknologi Rekayasa Otomotif,Tenis Meja
Anisa Toyibah ,PRODUKSI DAN MANAJEMEN INDUSTRI PERKEBUNAN ,Tenis Meja
No,Nama,Divisi,,,
1,Ahmad la'illana,Futsal,,,
2,Andre Tampubolon,Futsal,,,
3,Debora Dinawati Sihotang,Futsal,,,
5,Fajri kurniawan,Futsal,,,
6,Frans Yuda Rizki Pramudya,Futsal,,,
7,Habib Ishaq Annazar,Futsal,,,
8,Muhammad Iqbal Nurkholik,Futsal,,,
9,Muhammad Pratama Abidzar,Futsal,,,
11,Reza Fahmi Alkhamdani,Futsal,,,
12,Zeldi Aditya,Futsal,,,
14,Dela Rahmawati Febria,Voly,,,
15,FADILA AMELIA FEBRIYANTI,Voly,,,
16,Indra saputra,Voly,,,
17,Luluk hidayanti,Voly,,,
19,Parel prian dana,Voly,,,
20,Syva Meilatifah Angelita,Voly,,,
21,Umi Meilan,Voly,,,
22,Syahrul Al Asyibal,Catur,,,
26,Dinda Aulia Rahmadani,Basket,,,
27,INTAN SRIMAYA,Basket,,,
28,M PUTRA RAMADAN,Basket,,,
29,Marsanda Parasta,Basket,,,
31,MUHAMMAD RAFI RIDHO,Basket,,,
33,SUSI WULANDARI,Basket,,,
34,Ahmad Hafidz F,Badminton,,,
35,Alyarsi Amwalian Anfus,Badminton,,,
36,Andine Citra Lestari,Badminton,,,
37,APRIANSAH HIDAYAH,Badminton,,,
38,Aulia Juliana Bahri,Badminton,,,
41,Dinda Aulia Rahmadani,Badminton,,,
42,Eka Maulina,Badminton,,,
43,Elma Lestari,Badminton,,,
44,Enjel Simbolon,Badminton,,,
45,Hanum Yuliana Fitri,Badminton,,,
46,Hellen vanisa,Badminton,,,
47,Intan Wahyu Sabrina,Badminton,,,
48,M Akmal Dwi Nata,Badminton,,,
49,Octa Putri Ramadhani,Badminton,,,
50,Putri Umi Tarisa,Badminton,,,
51,Rahma Fadila,Badminton,,,
52,Rido Kurniawan,Badminton,,,
53,Rustin Ramadon Saputra,Badminton,,,
54,Salsabila Sintya Rahmah,Badminton,,,
55,Siska Apriliani,Badminton,,,
56,Sya'diyah,Badminton,,,
57,SYIFA RAMADHANI,Badminton,,,
58,Umi khoirullatifah,Badminton,,,
59,VIKRI KURNIAWAN,Badminton,,,
,,,,,
,Total Divisi Futsal,10,,,
,Total Divisi Tenis Meja,1,,,
,Total Divisi Catur,1,,,
,Total Divisi Voly,7,,,
,Total Divisi Basket,6,,,
,Total Divisi Badminton,24,,,
,,,,,
,TOTAL ANGGOTA ANGKATAN 24,49,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,,
,,,,Total Divisi Futsal,10
,,,,Total Divisi Tenis Meja,NaN
,,,,Total Divisi Catur,NaN
,,,,Total Divisi Voly,7
,,,,Total Divisi Basket,NaN
,,,,Total Divisi Badminton,0
,,,,,
,,,,TOTAL ANGGOTA ANGKATAN 24,NaN
Rosyid Adiptya Drestanto,2026,Teknologi Rekayasa Otomotif,Futsal
Muhamad Fadli Wijaya,2026,Teknologi Produksi Tanaman Pangan,Futsal
Noval Parselino ,2026,teknologi produksi tanaman pangan ,Futsal
Ataya Rizqullah Adila Yudha,2026,teknologi produksi tanaman pangan,Futsal
Tivall Alfares,2026,TEKNOLOGI PRODUKSI TANAMAN PANGAN,Futsal
I Made Raditya Swarwijaya ,2026,Hortikultura ,Futsal
Royan Apdika ,2026,Tekhnologi Perbenihan ,Futsal
Yoga Alfajar,2026,Teknologi Perbenihan,Futsal
Maulita Cindy Aulia,2026,Teknologi Produksi Tanaman Hortikultura ,Futsal
Ahmad Irsyad Kamil,2026,Teknologi Produksi Tanaman Hortikultura,Futsal
Farrel Petricko Nanlohi ,2026,Teknologi produksi tanaman hortikultura ,Futsal
Muhammad Revin Naufal Aziz,2026,Teknologi Produksi Tanaman Hortikultura,Futsal
Christoforus Satria Pradana,2026,Teknologi Rekayasa Otomotif ,Futsal
Muhammad Dharoni,2026,Produksi dan manajemen industri perkebunan,Futsal
Restu Hari Mulyadi Siregar ,2026,PRODUKSI DAN MANAJEMEN INDUSTRI PERKEBUNAN ,Futsal
M. Alfan Ibnu Faqih,2026,Produksi manajemen industri perkebunan ,Futsal
Refky Septa Anggara,2026,Produksi dan manajemen industri perkebunan,Futsal
Muhamad Annur Noviyanto ,2026,Produksi manajemen industri perkebunan ,Futsal
Andika Febrianto Sipahutar ,2026,produksi dan manajemen industri perkebunan ,Futsal
Renata Aulia Sari,2026,Produksi dan Manajemen Industri Perkebunan,Futsal
Suci Ramdani,2026,Produksi dan Manajemen Industri Perkebunan,Futsal
Tegar Wibisono,2026,PRODUKSI DAN MANAJEMEN INDUSTRI PERKEBUNAN,Futsal
Muhammad Yusuf Albana,2026,PRODUKSI Dan MANAJEMEN INDUSTRI PERKEBUNAN ,Futsal
Wandre Saputra Simamora ,2026,Produksi dan manajemen industri perkebunan ,Futsal
"M, Rafli Pratama ",2026,TEKNOLOGI PRODUKSI TANAMAN PERKEBUNAN ,Futsal
Mufit Arinal Zaka ,2026,Teknologi produksi tanaman perkebunan ,Futsal
Muhtar Anugra Novrianta,2026,teknologi produksi tanaman perkebunan,Futsal
Fitrah Zul Khairi,2026,Mekanisasi pertanian ,Futsal
Salmon Juan Bonsapia,2026,Mekanisasi pertanian ,Futsal
Muhammad Risky Alfaruq ,2026,Pengembangan Produk Argoindustri ,Futsal
Rafif Idzulfan Farizky ,2026,Pengembangan Produk Agroindustri ,Futsal
Raffael Aldian Alamsyah,2026,Pengembangan Produk Agroindustri ,Futsal
Destyannaufal Prasetya ,2026,Kimia Terapan ,Futsal
Deara Dwi Astika ,2026,Agribisnis peternakan ,Futsal
Zaid Abdillah Ronaldo,2026,agribisnis peternakan,Futsal
Feri Cahya Handaru,2026,agribisnis peternakan,Futsal
David Octavianus Ompusunggu,2026,Agribisnis Peternakan,Futsal
Davva Rofi Pratama ,2026,Agribisnis Peternakan ,Futsal
Fatkhur Riziq,2026,teknologi produksi ternak,Futsal
Lewi Pamungkas ,2026,Teklonogi produksi ternak ,Futsal
Misbah Saputra,2026,Teknologi Produksi Ternak,Futsal
Nabil Hibatullah,2026,Teknologi Produksi Ternak,Futsal
Prabowo Ahmad Sugiarto ,2026,Teknologi Produksi Ternak,Futsal
Muhammad Sayyid Ghazy Arkan ,2026,Teknologi Produksi Ternak ,Futsal
Rama Pratama Putra ,2026,Teknologi produksi ternak ,Futsal
Aditya Prima Yudha ,2026,Teknologi Produksi Ternak,Futsal
Alif Muhammad Zidan,2026,Teknologi Produksi Ternak,Futsal
Seno Prasetyo,2026,Teknologi Pakan Ternak,Futsal
Setiawan Hamid ,2026,Bisnis Digital ,Futsal
Rhidan Bima Satyando,2026,Pengelolaan Agribisnis,Futsal
I Nengah Widya Darma ,2026,Pengelolaan agribisnis ,Futsal
Raffa Ashrafi Akbar ,2026,AKUNTANSI BISNIS DIGITAL ,Futsal
Ihsan Dzaky ,2026,Agribisnis pangan ,Futsal
Fadil Adi Al Hafiz,2026,AGRIBISNIS PANGAN,Futsal
Cornelius Dear Matua Purba,2026,Akuntansi Perpajakan,Futsal
Muhammad Ghifari Al Huda,2026,Akuntansi Perpajakan ,Futsal
Sandes Al Hafsih,2026,pengelolaan perhotelan,Futsal
Rasya Widyaningrum,2026,Produksi Media,Futsal
Rejeki Manik.S,2026,TEKNIK SUMBER DAYA LAHAN DAN LINGKUNGAN,Futsal
Rama Adi Wijaya,2026,Teknologi rekayasa kimia industri,Futsal
Tri Prasetio,2026,Teknik Rekayasa Kimia Industri ,Futsal
Bagus Ferdiyanto,2026,Teknologi Rekayasa Kontruksi jalan dan jembatan,Futsal
Andika Pratama,2026,Teknologi Rekayasa Konstruksi Jalan dan Jembatan ,Futsal
Ibnusyah Alam,2026,Teknologi Rekayasa Konstruksi Jalan dan jembatan ,Futsal
M Yovi Anggara,2026,Teknologi Rekayasa Konstruksi Jalan dan Jembatan ,Futsal
Alif Fathu Rohman ,2026,TEKNOLOGI REKAYASA OTOMOTIF ,Futsal
Cheysa Nabigh Syafiq ,2026,teknologi rekayasa otomotif ,Futsal
Galang Reza Herlambang,2026,Teknologi Rekayasa Otomotif,Futsal
Hanan Warsetio ,2026,TEKNOLOGI REKAYASA OTOMOTIF ,Futsal
Leo Arifan,2026,Teknik rekayasa otomotif,Futsal
M Adhyaksa Siregar,2026,Teknik Rekayasa otomotif,Futsal
Muhamad Fadilah Zakki,2026,Teknologi Rekayasa Otomotif ,Futsal
Ahmad Kaka Sirojudin ,2026,Teknologi Rekayasa Otomotif ,Futsal
M. Naufal Ramadhan,2026,Teknologi Rekayasa Otomotif,Futsal
Laksono Budi Widodo ,2026,Teknologi Rekayasa Otomotif,Futsal
Rafi Afriyadi,2026,TEKNIK REKAYASA OTOMOTIF,Futsal
Yoga Afitra,2026,Teknologi Rekayasa Otomotif,Futsal
Feringgo Jonatan,2026,budidaya perikanan,Futsal
Firza Ardiyansyah ,2026,budidaya perikanan ,Futsal
Revando Ramadani ,2026,PERIKANAN TANGKAP ,Futsal
Daffa Raihan Adi Putra,2026,Manajemen informatika,Futsal
Agung Maulana Wijaya,2026,Teknologi Rekayasa Internet,Futsal
Farel Rangga Legawan,2026,Teknologi rekayasa internet,Futsal
Hammam Ayubie ,2026,Teknologi rekayasa perangkat lunak ,Futsal
M.Fahriansyah .R,2026,Teknologi rekayasa perangkat lunak ,Futsal
M. Raffi Mahardika,2026,Teknologi Rekayasa Perangkat Lunak,Futsal
Luthfan Yudaina Arifin,2026,Teknologi Rekayasa Perangkat Lunak,Futsal
Muhammad Fathul Alam ,2026,teknologi rekayasa perangkat lunak ,Futsal
Andrian Saputra,2026,Teknologi Rekayasa Elektronika,Futsal
Dwi Sudibio Nugroho,2026,Teknologi Rekayasa Elektronika,Futsal
Rafif Van Viura ,2026,Teknologi rekayasa elektronika ,Futsal
Marcchel,2026,TEKNOLOGI REKAYASA ELECTRONIKA,Futsal
Wahyu Saputra ,2026,Teknologi Rekayasa Elektronika ,Futsal
Ahmad Mauludin,2026,Bisnis Digital,Futsal
Muhammad Al Fatih,2026,Bisnis Digital,Futsal
Andreas Sirait ,2026,Teknologi perbenihan,Futsal
Axsen Situmorang ,2026,Teknologi Rekayasa Perangkat Lunak ,Futsal
Hafiz Dwi Afrizal,2026,TEKNOLOGI PERTANIAN,Futsal
Kurniawan Effendi,2026,teknologi perbenihan ,Futsal
Nur Laili Hanifatul Munawaroh,2026,Teknologi Produksi Tanaman Hortikultura,Futsal
Reihan Sanjaya,2026,Produksi tanaman perkebunan,Futsal
Revandika Chaniago ,2026,Teknologi Rekayasa Elektronika,Futsal
Fico Maulana Rannie,2026,,Futsal
Hatta Ramadhan,2026,,Futsal
Tio Akbar Aldi Anggara,2026,teknologi rekayasa elektronika,Futsal
Cantika Adella Pratiwi ,2026,Teknologi Produksi Tanaman Pangan,Badminton
Fifah Nur Anggraini,2026,Teknologi Produksi Tanaman Pangan,Badminton
Yoga Antama Segala ,2026,teknologi produksi tanaman pangan ,Badminton
Anggita Chaerunissa,2026,Hortikultura ,Badminton
Dika Fauzan Maulana ,2026,Hortikultura ,Badminton
Dion Erlangga Sianturi,2026,HORTIKULTURA,Badminton
Nadia Safitri ,2026,HORTIKULTURA ,Badminton
Ulfa Indah Lestari,2026,Hortikultura,Badminton
Muhammad Rasyah Fachri Wijaya ,2026,Teknologi Produksi Tanaman Holtikultura,Badminton
Ni Komang Cinta Maharani ,2026,Teknologi produksi tanaman hortikultura ,Badminton
Alifah Amanda,2026,Produksi Tanaman Perkebunan,Badminton
Rendy Adi Saputra ,2026,Produksi Tanaman Perkebunan ,Badminton
Vigo Putra Pratama,2026,Produksi tanaman perkebunan PTK ,Badminton
Dika Candra,2026,Produksi dan Manajemen Industri Perkebunan,Badminton
Citra Meilani ,2026,Produksi Manajemen Industri Perkebunan ,Badminton
Hafif Ridho Ramadan ,2026,Produksi dan manajemen industri perkebunan ,Badminton
Yinuar Jibril Mahardhika ,2026,produksi dan menajemen industri perkebunan ,Badminton
Merta Nia,2026,PRODUKSI & MENAJEMEN INDUSTRI PERKEBUNAN ,Badminton
Dava Khairullah,2026,teknologi produksi tanaman perkebunan,Badminton
Deanita Kinanti Putri ,2026,Teknologi Produksi Tanaman Perkebunan ,Badminton
Zaki Khoerul Anam,2026,teknologi produksi tanaman perkebunan ,Badminton
Dendi Rio Andika,2026,Teknologi produksi tanaman perkebunan,Badminton
Dita Rosnalia,2026,TEKNOLOGI PRODUKSI TANAMAN PERKEBUNAN ,Badminton
Gideon Grachio Aiko Asmara,2026,Teknologi Produksi Tanaman Perkebunan,Badminton
Rahma Aulia Putri,2026,teknologi produksi tanaman perkebunan,Badminton
M Sifa Ardiansyah ,2026,Mekanisasi pertanian ,Badminton
Naila Nikmatul Muna ,2026,Teknologi Pangan ,Badminton
Syafirah ,2026,TEKNOLOGI PANGAN ,Badminton
Nadia Dewi Zuliar Putri,2026,Teknologi pangan,Badminton
Annisa Wanda,2026,Pengembangan Agroindustri,Badminton
Reno Aji Wiratama ,2026,Kimia terapan ,Badminton
Cherani Almira Putri ,2026,Teknologi pangan halal ,Badminton
Muhammad Rafi Sahara Maha,2026,Agribisnis peternakan,Badminton
Rifana Agustina,2026,Agribisnis Peternakan,Badminton
Syahrul Ahmad Muzaki ,2026,agribisnis peternakan,Badminton
Andrean Susanto,2026,Agribisnis Peternakan,Badminton
Mutiara Ananda,2026,Agribisnis Peternakan,Badminton
Natasyah Amellia ,2026,AGRIBISNIS PETERNAKAN ,Badminton
Adzka Maulana,2026,Agribisnis Peternakan,Badminton
M Arrel Reza Dwi Prasetia,2026,Agribisnis Peternakan,Badminton
Rafi Dwi Abdillah ,2026,Agribisnis peternakan ,Badminton
Andhika Pratama Sujarwanto ,2026,Teknologi produksi ternak ,Badminton
Muhammad Nafis Firjatullah ,2026,teknologi produksi ternak ,Badminton
Rizki Wahyu Saputro,2026,Teknologi Produksi Ternak ,Badminton
Alvin Nugraha ,2026,Teknologi Pakan Ternak ,Badminton
Anggraeni Triwidyasari,2026,Teknologi Pakan Ternak,Badminton
Berlian Nur Karim,2026,Teknologi Pakan Ternak,Badminton
Mahdi Firdaus ,2026,Bisnis digital ,Badminton
Sella Defita Wulandari,2026,Bisnis Digital,Badminton
Nicky Andre Aprisyah,2026,Bisnis Digital,Badminton
Ashilla Zahrotunnafi'Ah Putri ,2026,Pengelolaan Agribisnis ,Badminton
Devi Juliana ,2026,Pengelolaan Agribisnis ,Badminton
Wayan Wildan Alinzki,2026,Pengelolaan agribisnis ,Badminton
Fira Dwiandira ,2026,pengelolaan agribisnis ,Badminton
Mar Ana Dwi Parma Choirunnisa,2026,Pengelolaan Agribisnis,Badminton
Vima Mulia,2026,Pengelolaan agribisnis ,Badminton
Nasrotunisa Nabila Ulya'Simah,2026,Pengelolaan Agribisnis,Badminton
Bunga Salsabila ,2026,Pengelolaan agribisnis ,Badminton
Rahul Tetra Andreza,2026,pengelolaan agribisnis,Badminton
Vira Junita,2026,Pengelolaan agribisnis,Badminton
Devi Hafiizhoh,2026,Pengelolaan Agribisnis,Badminton
Muhammad Pahri Pulungan,2026,Akuntansi bisnis digital,Badminton
Nunsanah Aulia Putri,2026,Akuntansi bisnis digital,Badminton
Salomo Santoso,2026,Akuntansi Bisnis Digital,Badminton
Rafli Ramadhan Effendi,2026,Akuntansi Bisnis Digital,Badminton
Zhahra Kamila Ahmad ,2026,Akuntansi Bisnis Digital ,Badminton
Muhammad Akbar Rifa'I ,2026,Akuntansi Bisnid Digital ,Badminton
Adelia Agustin,2026,Agribisnis pangan,Badminton
Erli Ranti ,2026,Agribisnis pangan ,Badminton
M.Syahrul Putra Al Arief,2026,Agribisnis pangan ,Badminton
Lintang Jaya Sekhunting,2026,Agribisnis Pangan,Badminton
Tiara Zikri Ramadani,2026,agribisnis pangan,Badminton
Alya Natasya ,2026,Agribisnis Pangan,Badminton
Hery Saputra,2026,Agribisnis Pangan,Badminton
Kelmi Afrilin Damanik,2026,Agribisnis Pangan,Badminton
Cahaya Khairunnisa,2026,Agribisnis Pangan,Badminton
Gestrie Caresta,2026,AGRIBISNIS PANGAN ,Badminton
Rafli Rahmadani ,2026,Agribisnis Pangan ,Badminton
Wulan Adelia Putri,2026,Akuntansi Perpajakan,Badminton
Amanda Fitrah,2026,Akuntansi Perpajakan,Badminton
Nopik Nur Wahid,2026,Akuntansi Perpajakan,Badminton
M. Kenza Araya,2026,Akuntansi Perpajakan,Badminton
Yulis,2026,AKUNTANSI PERPAJAKAN,Badminton
Putri Nabila Ramadhani,2026,perjalanan wisata,Badminton
Salsabila ,2026,Perjalanan wisata ,Badminton
Afifah Nurbaiti ,2026,Perjalanan Wisata,Badminton
M. Nabil Raihan,2026,Perjalanan Wisata,Badminton
Septiana Syahfitri ,2026,Perjalanan wisata ,Badminton
Annisa Citra Nandes ,2026,perjalanan wisata ,Badminton
Juan Manuel Simamora,2026,Pengelolaan perhotelan,Badminton
Slavina Trian Gustiany,2026,Pengelolaan Perhotelan,Badminton
Yuslinda Martha Andriyani ,2026,pengelolaan perhotelan ,Badminton
Jefan Haholongan Saragih,2026,Pengelolaan konvensi dan acara,Badminton
Aiyra Putri Rohendra ,2026,Produksi Media,Badminton
Ciersa Arum Maulida,2026,Produksi Media,Badminton
Arta Cania Dewi ,2026,bahasa inggris untuk komunikasi bisnis dan profesional ,Badminton
Na Dede Riki Irawan,2026,Bahasa inggris untuk komunikasi bisnis dan profesional,Badminton
Nadia Utami,2026,sumber daya lahan dan lingkungan,Badminton
Bagas Iqbal Nurasyid ,2026,Teknologi Rekayasa kimia Industri ,Badminton
Angga Yulianto,2026,Teknologi rekayasa konstruksi jalan dan jembatan,Badminton
Nadia Ahda Anjumi,2026,Teknologi Rekayasa Konstruksi Jalan dan Jembatan,Badminton
Delia Indah Sari ,2026,Teknologi Rekayasa Konstruksi Jalan Dan Jembatan ,Badminton
Fakhri Triwicaksono ,2026,Teknologi Rekayasa Konstruksi Jalan dan Jembatan ,Badminton
Rizkha Dwi Septika Sari,2026,Teknologi Rekayasa Konstruksi Jalan dan Jembatan,Badminton
Ilham Vidhiastira Dermawan ,2026,Teknologi Rekayasa Otomotif ,Badminton
Ahmad Alfarido Saputra,2026,teknologi rekayasa otomotif,Badminton
Rahmat Setiawan,2026,Teknologi Rekayasa Otomotif,Badminton
Randy Dian Saputra ,2026,teknologi rekayasa otomotif ,Badminton
Yusuf Fariz Prasetyo ,2026,Teknologi Rekayasa Otomotif ,Badminton
Andra Andreansyah ,2026,Teknologi Rekayasa Otomotif ,Badminton
Dio Rangga Saputra ,2026,Teknologi Rekayasa otomotif,Badminton
Farelliyansyah,2026,Teknologi rekayasa otomotif,Badminton
Joyo Satrio,2026,Teknologi Rekayasa Otomotif,Badminton
Zidane Aditya ,2026,Teknologi rekayasa otomotif ,Badminton
Zacklly Raditya Pasya ,2026,Teknologi Rekayasa Otomotif ,Badminton
Oki Adi Prasetyo,2026,Budidaya Perikanan,Badminton
Ammarulfadli ,2026,Teknologi pembenihan ikan ,Badminton
Berliana Permata Putri,2026,teknologi pembenihan ikan ,Badminton
Dafa Hafizta ,2026,Teknologi Akuakultur ,Badminton
Selvi Aprilia ,2026,teknologi akuakultur ,Badminton
Atika Anggraini,2026,MANAJEMEN INFORMATIKA,Badminton
Zaky Tanzil Azizi,2026,Manajemen Informatika ,Badminton
Chelsea Cloudia ,2026,manajemen informatika ,Badminton
Eko Kusuma Wijaya ,2026,Menajemen informatika ,Badminton
Fadli Alfarizi,2026,Manajemen Informatika,Badminton
Muhammad Almun Syarfana ,2026,Manajemen Informatika ,Badminton
Riski Aditya ,2026,Manajemen Informatika,Badminton
Muhammad Farhan Fadillah,2026,Manajemen Informatika,Badminton
Yuni Sakila,2026,Manajemen Informatika,Badminton
A. Zahra Caprina Putri,2026,Teknologi Rekayasa Internet,Badminton
Azis Bastiawan ,2026,Teknologi Rekayasa Internet ,Badminton
Zalva Ollivia Stevanie ,2026,Teknologi rekayasa internet ,Badminton
Erick Andrias,2026,Teknologi Rekayasa Internet,Badminton
Tegar Maulana,2026,Teknologi rekayasa internet,Badminton
Muhamad Syahrul Mubarok ,2026,teknologi rekayasa perangkat lunak ,Badminton
Muhammad Ivan A.C,2026,Teknologi Rekayasa Perangkat Lunak,Badminton
Dicky Fabiando Adam,2026,Teknologi Rekayasa Perangkat Lunak,Badminton
Ghani Rizky,2026,Teknologi Rekayasa Perangkat Lunak,Badminton
Muhammad Ramadhani,2026,teknologi rekayasa perangkat lunak,Badminton
M. Farrel Virgiano,2026,SAINS DATA TERAPAN,Badminton
Rangga Yuda Pratama,2026,Teknologi produksi ternak ,Badminton
Ghaly Ahmad Hafizh,2026,Pengelolaan perhotelan ,Badminton
Gilang Satya Nugraha,2026,Teknologi Perbenihan,Badminton
Ahmad Huzaifah,2026,teknik rekayasa otomotif,Badminton
Aril Kurniawan ,2026,produksi tanaman perkebunan ,Badminton
Diki Candra,2026,Produksi dan manajemen industri perkebunan,Badminton
Dini Masela,2026,TEKNOLOGI REKAYASA KONTRUKSI JALAN DAN JEMBATAN ,Badminton
Galang Pratama,2026,TEKNOLOGI PERBENIHAN,Badminton
Khaila Citra Cahyani,2026,Teknologi Rekayasa Kimia Industri ,Badminton
M.Faza Rifat Akbar,2026,Teknologi Produksi Tanaman Pangan,Badminton
Marsha Azaria,2026,Manajemen Informatika,Badminton
Muhammad Zidane Fil Rizky ,2026,Bahasa inggris untuk komunikasi bisnis dan profesional ,Badminton
Refa Ardian Putra,2026,Teknologi Rekayasa Perangkat Lunak,Badminton
Rizky  Julian,2026,Teknologi rekayasa internet,Badminton
Amelia Lestari,2026,,Badminton
Atiga Fiter,2026,,Badminton
Della Monica,2026,,Badminton
Farel Alpahrezi,2026,Teknologi Rekayasa Otomotif,Badminton
Naufal Fahril Farid,2026,Teknologi Tanaman Perkebunan,Badminton
Rafli Bimantara Wahyono,2026,,Badminton
Ratu Ziffa,2026,,Badminton
Calista Putri Shabrina,26721035,Produksi Tanaman Perkebunan,Basket
Pandu Martha Dinata,26722086,Produksi manajemen industri perkebunan ,Basket
Muhammad Beberian Al Fath,26724019,TEKNOLOGI PRODUKSI TANAMAN PERKEBUNAN,Basket
Aji Pangestu Nugraha ,26731004,Mekanisasi pertanian ,Basket
Cindi Berlina Putri,26732042,teknologi pangan,Basket
Tias Salsa Cesar,26733065,Pengembangan Produk Agroindustri,Basket
Jesen Iberda,26741073,Agribisnis Peternakan,Basket
M.Raditya Nur Wahid ,26742018,Teknologi Produksi Ternak ,Basket
Muhammad Zaki Ali'Ka,26750053,Bisnis digital ,Basket
Deva Nur Aziza,26753080,Agribisnis pangan,Basket
Muhammad ridwan Pratama ,26754161,akuntansi perpajakan ,Basket
Sultan Al Afghan Rodella Usmansah ,26756030,Pengelolaan Perhotelan ,Basket
Adli Arkan Athaullah,26756036,Pengelolaan Perhotelan,Basket
Shinta Nurrinka Putri ,26759024,bahasa inggris komunikasi bisnis dan profesional ,Basket
Titis Nindira Andjani,26759055,Bahasa Inggris untuk Komunikasi Bisnis dan Profesional,Basket
Rizka Ade Setiani,26762031,Teknologi Rekayasa Kimia Industri,Basket
Muhammad Kadafi ,26771016,budidaya perikanan ,Basket
Aminatuzzahra,26781066,Manajemen informatika,Basket
Muhammad Rafi Husna ,26782078,Teknologi Rekayasa Internet ,Basket
Yusuf Khafi Fauzan ,26785052,SAINS DATA TERAPAN ,Basket
Qisma Fadila,267510058,BISNIS DIGITAL,Basket
Defi Destiani,-,TEKNOLOGI PRODUKSI TANAMAN HORTIKULTURA,Basket
Genta Kimas Ramadhan,-,Teknologi Rekayasa Internet,Basket
M.Ridwan,-,Produksi Media,Basket
Muhammad Denti Nur Yafi,-,Teknik Sumberdaya Lahan Dan lingkungan ,Basket
Rasyid Hidayat Arroyan,-,Bisnis digital,Basket
Khoiria Aini,2026,Teknologi Produksi Tanaman Pangan,Volly
Abdan Algifari ,2026,PRODUKSI TANAMAN PERKEBUNAN ,Volly
Agil Dwi Pratama ,2026,produksi tanaman perkebunan ,Volly
Anita Sekar Arum ,2026,produksi tanaman perkebunan ,Volly
Merryx Christian Lewera ,2026,Produksi Tanaman Perkebunan ,Volly
Bela Sentia ,2026,Produksi tanaman perkebunan ,Volly
Chelsea Aprilia ,2026,Produksi tanaman perkebunan ,Volly
Herdika Rifandi,2026,Produksi dan Manajemen Industri Perkebunan,Volly
Muhamad Noval Nur Halim ,2026,PRODUKSI MANAJEMEN INDUSTRI PERKEBUNAN ,Volly
Adi Darma,2026,Pengelolaan Perkebunan kopi ,Volly
Mikola Arfin Dani,2026,Pengelolaan perkebunan kopi ,Volly
Riduan Kondang,2026,Pengelolaan perkebunan kopi,Volly
Fadilah Haby,2026,Mekanisasi pertanian,Volly
Alfi Hamdan,2026,pengembangan produk agroindustri ,Volly
Dimas Setia,2026,agribisnis peternakan,Volly
Rafli Rahmad Kurniawan ,2026,Agribisnis peternakan ,Volly
Fajar Wahyu Ramadhani,2026,Teknologi produksi ternak,Volly
Reval Almet Piskara,2026,PENGELOLAAN AGRIBISNIS,Volly
Kadek Revan ,2026,pengelolaan Agribisnis ,Volly
Febri Herdianto,2026,Pengelolaan Agribisnis,Volly
Putri Karisa Rahmadani ,2026,pengelolaan agribisnis ,Volly
Febrina Trivia Cahya Kinanti ,2026,Akuntansi Bisnis Digital ,Volly
Jessica Ayuningtyas,2026,Akuntansi Bisnis Digital,Volly
Saul Sanjaya Pardosi,2026,Akuntansi Bisnis Digital,Volly
Claudya Aurely Calista Rufi,2026,Akuntansi Perpajakan,Volly
Nayza Ayu Dwi Andari,2026,Akuntansi Perpajakan,Volly
Naiza Citra Robiah ,2026,Perjalanan Wisata ,Volly
Rayna Afraah Darlie ,2026,PERJALANAN WISATA ,Volly
Ridho Pratama Kawihing ,2026,PENGELOLAAN PERHOTELAN ,Volly
Made Setya Rini,2026,Bahasa inggris untuk komunikasi bisnis dan profesional,Volly
Zianka Velove Vexia,2026,Teknik sumberdaya lahan dan lingkungan,Volly
Ahmad Dendy Nazeli,2026,Teknologi Rekayasa Kimia Industri,Volly
Thasya Aulia,2026,Teknologi Rekayasa Kimia Industri,Volly
Ayu Aprilia,2026,Teknologi rekayasa kimia industri ,Volly
Apriayansa,2026,TEKNOLOGI REKAYASA KONSTRUKSI JALAN DAN JEMBATAN ,Volly
Eykel Primsa Tarigan,2026,Teknologi Rekayasa Konstruksi Jalan dan Jembatan,Volly
M Alfarel Julianda,2026,teknologi rekayasa otomotif,Volly
Agil Aditiya Putra ,2026,Teknologi rekayasa otomotif ,Volly
Marselinus Bonardo Sianturi,2026,teknologi rekayasa otomotif,Volly
Abigail Nasywa Putri Hadi,2026,BUDIDAYA PERIKANAN ,Volly
Rahya Ilham Anggadikira ,2026,Budidaya perikanan ,Volly
Bagus Dwi Kurnia ,2026,Teknologi Rekayasa Internet ,Volly
Abdul Aziz Arkaan,2026,Teknologi Rekayasa Perangkat Lunak,Volly
Bagus Dwi Prawira,2026,Teknologi Rekayasa Perangkat Lunak,Volly
M Evan Suganda ,2026,Teknologi Rekayasa Perangkat Lunak ,Volly
Risyad Fegi Fahlany,2026,Teknologi rekayasa elektronika,Volly
Kawanda Jaya Silitonga,2026,Bisnis Digital,Volly
Cuk Zea Zekhaly Syahira ,2026,Gizi klinis ,Volly
Dita Maya Sari ,2026,teknologi produksi tanaman holtikultura ,Volly
Febri Herdianto,2026,Pengelolaan agribisnis,Volly
Muhammad Rizki Kurnia ,2026,Teknologi Produksi Ternak,Volly
Sandro D. Panjaitan ,2026,Teknologi Rekayasa Internet ,Volly
Anindia Ayu Melati,2026,manajemen informatika ,Volly
Aditya Mahmuda,2026,Teknologi Perbenihan,Volly
Dinda O,2026,,Volly
Muhammad Azmi Hidayatullah,2026,Teknologi produksi ternak ,Catur
Muhamad Rusli ,2026,Agribisnis pangan,Catur
Muhammad Fajar Irawan ,2026,Akuntansi Perpajakan ,Catur
Dzakwan Al Hayat,2026,Perjalanan Wisata,Catur
M. Hafitz Triyuda Putra,2026,Produksi Media,Catur
M.Hafitz Triyuda Putra ,2026,Produksi Media,Catur
Fino Indria Fahreza,2026,Teknologi Rekayasa Kimia Industri ,Catur
Aldovan Nadhif Antoni ,2026,Teknologi Rekayasa Konstruksi Jalan Dan Jembatan ,Catur
Bima Lanang Aji Saputra,2026,Teknologi Rekayasa Konstruksi Jalan dan Jembatan,Catur
Farel Zulhaida Hakim,2026,Teknologi Rekayasa Kontruksi Jalan Dan Jembatan,Catur
Abdur Rouf Al-Abid ,2026,TEKNOLOGI REKAYASA OTOMOTIF ,Catur
Danni Windo Harapan Manik ,2026,Teknologi Rekayasa Otomotif ,Catur
Meaza Dewantara Hidayat ,2026,Teknologi Rekayasa Internet ,Catur
Khalil Gibran,2026,Teknologi Rekayasa Kimia Industri,Catur
Wilda Sindiana Sidabutar,2026,Pengembangan produk agroindustri,Catur
"Thiosa Azahra Silviana
",2026,pengelolaan agribisnis,Catur
Muhammad Daffa Fadlil,2026,produksi tanaman perkebunan,Tenis Meja
Rio Fahlefi ,2026,teknologi produksi tanaman perkebunan,Tenis Meja
Wahyu Satya Aji,2026,Akuntansi Bisnis Digital,Tenis Meja
Nabil An Naupal,2026,perjalanan wisata,Tenis Meja
CSV;

function cleanText(?string $text): string
{
    $s = str_replace(["\r", "\n", "\t"], ' ', (string)$text);
    $s = preg_replace('/\s+/u', ' ', trim($s));
    return (string)$s;
}

function cleanName(?string $text): string
{
    $s = cleanText($text);
    // Perbaiki koma typo di singkatan depan seperti "M, Rafli Pratama" -> "M. Rafli Pratama"
    $s = preg_replace('/^M,\s+/i', 'M. ', $s);
    $s = preg_replace('/\s+/u', ' ', trim((string)$s));
    return (string)$s;
}

function normKey(string $name): string
{
    $s = mb_strtolower($name, 'UTF-8');
    // Samakan "M.Hafitz" dan "M. Hafitz" saat pengecekan duplikat identik
    $s = preg_replace('/[^a-z0-9]/', '', $s);
    return (string)$s;
}

function mapDivisi(string $rawDiv): ?array
{
    $d = strtolower(cleanText($rawDiv));
    if ($d === 'futsal') {
        return ['id' => 1, 'label' => 'Futsal', 'pw' => 'futsal'];
    }
    if ($d === 'basket') {
        return ['id' => 2, 'label' => 'Basket', 'pw' => 'basket'];
    }
    if ($d === 'badminton' || strpos($d, 'bulu tangkis') !== false) {
        return ['id' => 3, 'label' => 'Badminton', 'pw' => 'badminton'];
    }
    if (in_array($d, ['volly', 'voly', 'voli'], true)) {
        return ['id' => 4, 'label' => 'Voli', 'pw' => 'voli'];
    }
    if ($d === 'catur') {
        return ['id' => 6, 'label' => 'Catur', 'pw' => 'catur'];
    }
    if ($d === 'tenis meja') {
        return ['id' => 7, 'label' => 'Tenis Meja', 'pw' => 'tenismeja'];
    }
    return null;
}

$fp = fopen('php://temp', 'r+');
fwrite($fp, $rawCsv);
rewind($fp);

$mode = '';
$parsedRows = [];
$rowIndex = 0;

while (($cols = fgetcsv($fp, 0, ',', '"', '\\')) !== false) {
    $rowIndex++;
    $c0 = cleanText($cols[0] ?? '');
    $c1 = cleanText($cols[1] ?? '');
    $c2 = cleanText($cols[2] ?? '');
    $c3 = cleanText($cols[3] ?? '');

    if ($c0 === '' && $c1 === '' && $c2 === '' && $c3 === '') {
        continue;
    }

    // Deteksi header section
    if (stripos($c0, 'DIVISI ') === 0) {
        $mode = '2025';
        continue;
    }
    if ($c0 === 'Nama Lengkap' && $c1 === 'Prodi') {
        $mode = '2025';
        continue;
    }
    if ($c0 === 'No' && $c1 === 'Nama' && $c2 === 'Divisi') {
        $mode = '2024';
        continue;
    }

    // Lewati baris ringkasan / total pada blok 2024
    if ($mode === '2024') {
        if ($c0 === '' || !ctype_digit($c0)) {
            // Begitu masuk ke blok 2026 (col0 berupa nama dan col1 berupa 2026 atau NPM)
            if ($c0 !== '' && ($c1 === '2026' || $c1 === '-' || preg_match('/^[0-9]{7,15}$/', $c1))) {
                $mode = '2026';
            } else {
                continue;
            }
        }
    }

    if ($mode === '2025') {
        $nama = cleanName($c0);
        if ($nama === '') {
            continue;
        }
        $prodi = $c1 !== '' ? $c1 : null;
        // Format: Nama,Prodi,Angkatan,Divisi OR Nama,Prodi,Divisi[,Lolos]
        if (preg_match('/^(202[0-9])(\/202[0-9])?$/', $c2, $mAng)) {
            $angkatan = (int)$mAng[1];
            $rawDiv = $c3;
        } else {
            $angkatan = 2025;
            $rawDiv = $c2;
        }
        $divInfo = mapDivisi($rawDiv);
        if (!$divInfo) {
            throw new RuntimeException("Baris #{$rowIndex} (mode 2025) divisi tidak dikenal: '{$rawDiv}' untuk '{$nama}'");
        }
        $parsedRows[] = [
            'nama_lengkap' => $nama,
            'prodi'        => $prodi,
            'angkatan'     => $angkatan,
            'npm_asli'     => null,
            'div'          => $divInfo,
        ];
    } elseif ($mode === '2024') {
        $nama = cleanName($c1);
        $divInfo = mapDivisi($c2);
        if (!$divInfo || $nama === '') {
            throw new RuntimeException("Baris #{$rowIndex} (mode 2024) data tidak valid: nama='{$nama}', div='{$c2}'");
        }
        $parsedRows[] = [
            'nama_lengkap' => $nama,
            'prodi'        => null,
            'angkatan'     => 2024,
            'npm_asli'     => null,
            'div'          => $divInfo,
        ];
    } elseif ($mode === '2026') {
        $nama = cleanName($c0);
        if ($nama === '') {
            continue;
        }
        $npmAsli = null;
        if (preg_match('/^[0-9]{7,15}$/', $c1)) {
            $npmAsli = $c1;
        } elseif ($c1 !== '2026' && $c1 !== '-') {
            throw new RuntimeException("Baris #{$rowIndex} (mode 2026) kolom angkatan/NPM tidak dikenali: '{$c1}' untuk '{$nama}'");
        }
        $prodi = $c2 !== '' ? $c2 : null;
        $divInfo = mapDivisi($c3);
        if (!$divInfo) {
            throw new RuntimeException("Baris #{$rowIndex} (mode 2026) divisi tidak dikenal: '{$c3}' untuk '{$nama}'");
        }
        $parsedRows[] = [
            'nama_lengkap' => $nama,
            'prodi'        => $prodi,
            'angkatan'     => 2026,
            'npm_asli'     => $npmAsli,
            'div'          => $divInfo,
        ];
    } else {
        throw new RuntimeException("Baris #{$rowIndex} berada di luar section yang dikenali: {$c0}");
    }
}
fclose($fp);

// Muat data anggota & users yang sudah ada di DB agar idempoten
$existingMemberKeys = [];
foreach ($pdo->query("SELECT nama_lengkap, angkatan, id_divisi FROM anggota") as $ex) {
    $k = normKey($ex['nama_lengkap']) . '|' . (int)$ex['angkatan'] . '|' . (int)$ex['id_divisi'];
    $existingMemberKeys[$k] = true;
}

$usedUsernames = [];
foreach ($pdo->query("SELECT username FROM users") as $uRow) {
    $usedUsernames[mb_strtolower($uRow['username'], 'UTF-8')] = true;
}

$usedNpms = [];
foreach ($pdo->query("SELECT npm FROM anggota") as $nRow) {
    $usedNpms[$nRow['npm']] = true;
}

$usedEmails = [];
foreach ($pdo->query("SELECT email FROM anggota UNION SELECT email FROM users") as $eRow) {
    $usedEmails[mb_strtolower($eRow['email'], 'UTF-8')] = true;
}

$usedKodes = [];
foreach ($pdo->query("SELECT kode_anggota FROM anggota") as $kRow) {
    $usedKodes[$kRow['kode_anggota']] = true;
}

// Hitung password hash sekali per divisi
$pwHashes = [];
foreach (['futsal', 'basket', 'badminton', 'voli', 'catur', 'tenismeja'] as $pwPlain) {
    $pwHashes[$pwPlain] = password_hash($pwPlain, PASSWORD_DEFAULT);
}

$idJabatanAnggotaAktif = (int)$pdo->query("SELECT id_jabatan FROM jabatan WHERE nama_jabatan = 'Anggota Aktif' ORDER BY id_jabatan ASC LIMIT 1")->fetchColumn();
if ($idJabatanAnggotaAktif <= 0) {
    $idJabatanAnggotaAktif = 19;
}

$seqByAngkatan = [2024 => 0, 2025 => 0, 2026 => 0];
foreach ($pdo->query("SELECT angkatan, COUNT(*) c FROM anggota GROUP BY angkatan") as $r) {
    $seqByAngkatan[(int)$r['angkatan']] = (int)$r['c'];
}

$seenInBatch = [];
$duplicatesSkipped = [];
$usernameAdjusted = [];
$statsAngkatan = [2024 => 0, 2025 => 0, 2026 => 0];
$statsDivisi = [];
$globalEmailCounter = (int)$pdo->query("SELECT COALESCE(MAX(id_anggota), 0) FROM anggota")->fetchColumn();
$insertedAnggota = 0;
$insertedUsers = 0;

$insAgt = $pdo->prepare("
    INSERT INTO anggota (kode_anggota, npm, nama_lengkap, prodi, email, no_hp, id_divisi, id_jabatan, angkatan, status_keanggotaan)
    VALUES (:kode, :npm, :nama, :prodi, :email, '-', :divisi, :jabatan, :angkatan, 'Aktif')
");

$insUsr = $pdo->prepare("
    INSERT INTO users (username, email, password, nama_lengkap, role, id_anggota, status_akun)
    VALUES (:uname, :email, :pw, :nama, 'anggota', :id_agt, 'Aktif')
");

$pdo->beginTransaction();
try {
    foreach ($parsedRows as $item) {
        $batchKey = normKey($item['nama_lengkap']) . '|' . $item['angkatan'] . '|' . $item['div']['id'];
        if (isset($seenInBatch[$batchKey])) {
            $duplicatesSkipped[] = "{$item['nama_lengkap']} ({$item['div']['label']} {$item['angkatan']})";
            continue;
        }
        $seenInBatch[$batchKey] = true;

        if (isset($existingMemberKeys[$batchKey])) {
            $duplicatesSkipped[] = "[Sudah di DB] {$item['nama_lengkap']} ({$item['div']['label']} {$item['angkatan']})";
            continue;
        }

        $ang = $item['angkatan'];
        $seqByAngkatan[$ang] = ($seqByAngkatan[$ang] ?? 0) + 1;
        do {
            $kode = 'AGT-' . $ang . '-' . str_pad((string)$seqByAngkatan[$ang], 3, '0', STR_PAD_LEFT);
            if (!isset($usedKodes[$kode])) {
                break;
            }
            $seqByAngkatan[$ang]++;
        } while (true);
        $usedKodes[$kode] = true;

        if ($item['npm_asli'] !== null && !isset($usedNpms[$item['npm_asli']])) {
            $npm = $item['npm_asli'];
        } else {
            $prefix2 = substr((string)$ang, -2);
            $nSeq = $seqByAngkatan[$ang];
            do {
                $npm = $prefix2 . '000' . str_pad((string)$nSeq, 4, '0', STR_PAD_LEFT);
                $nSeq++;
            } while (isset($usedNpms[$npm]));
        }
        $usedNpms[$npm] = true;

        // Email unik berbasis slug nama + counter
        $globalEmailCounter++;
        $slug = strtolower((string)preg_replace('/[^a-zA-Z0-9]+/', '.', $item['nama_lengkap']));
        $slug = trim($slug, '.');
        if ($slug === '') {
            $slug = 'anggota';
        }
        $slug = substr($slug, 0, 50);
        do {
            $email = $slug . '.' . $globalEmailCounter . '@polinela.ac.id';
            if (!isset($usedEmails[mb_strtolower($email, 'UTF-8')])) {
                break;
            }
            $globalEmailCounter++;
        } while (true);
        $usedEmails[mb_strtolower($email, 'UTF-8')] = true;

        // Username persis nama sesuai data (tambahkan pembeda bila nama persis sama sudah ada di tabel users)
        $baseUname = mb_substr($item['nama_lengkap'], 0, 60, 'UTF-8');
        $uname = $baseUname;
        if (isset($usedUsernames[mb_strtolower($uname, 'UTF-8')])) {
            $suffixDiv = ' (' . $item['div']['label'] . ')';
            $cand = mb_substr($item['nama_lengkap'], 0, 60 - mb_strlen($suffixDiv, 'UTF-8'), 'UTF-8') . $suffixDiv;
            if (!isset($usedUsernames[mb_strtolower($cand, 'UTF-8')])) {
                $uname = $cand;
            } else {
                $suffixAng = ' (' . $item['div']['label'] . ' ' . $ang . ')';
                $cand2 = mb_substr($item['nama_lengkap'], 0, 60 - mb_strlen($suffixAng, 'UTF-8'), 'UTF-8') . $suffixAng;
                $uname = $cand2;
                $n = 2;
                while (isset($usedUsernames[mb_strtolower($uname, 'UTF-8')])) {
                    $suf = " {$n}";
                    $uname = mb_substr($cand2, 0, 60 - strlen($suf), 'UTF-8') . $suf;
                    $n++;
                }
            }
            $usernameAdjusted[] = "{$item['nama_lengkap']} ({$item['div']['label']} {$ang}) -> username: \"{$uname}\"";
        }
        $usedUsernames[mb_strtolower($uname, 'UTF-8')] = true;

        $insAgt->execute([
            ':kode'     => $kode,
            ':npm'      => $npm,
            ':nama'     => $item['nama_lengkap'],
            ':prodi'    => $item['prodi'],
            ':email'    => $email,
            ':divisi'   => $item['div']['id'],
            ':jabatan'  => $idJabatanAnggotaAktif,
            ':angkatan' => $ang,
        ]);
        $newIdAnggota = (int)$pdo->lastInsertId();
        $insertedAnggota++;

        $pwPlain = $item['div']['pw'];
        $insUsr->execute([
            ':uname'  => $uname,
            ':email'  => $email,
            ':pw'     => $pwHashes[$pwPlain],
            ':nama'   => $item['nama_lengkap'],
            ':id_agt' => $newIdAnggota,
        ]);
        $insertedUsers++;

        $statsAngkatan[$ang] = ($statsAngkatan[$ang] ?? 0) + 1;
        $divLbl = $item['div']['label'];
        $statsDivisi[$divLbl] = ($statsDivisi[$divLbl] ?? 0) + 1;
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "GAGAL IMPOR: " . $e->getMessage() . "\n");
    exit(1);
}

echo "=== HASIL IMPOR ANGGOTA BARU ===\n";
echo "Total baris terbaca dari CSV : " . count($parsedRows) . "\n";
echo "Total anggota diimpor         : {$insertedAnggota}\n";
echo "Total akun login dibuat       : {$insertedUsers}\n\n";

echo "Rincian per Angkatan:\n";
foreach ($statsAngkatan as $thn => $jml) {
    echo "  - Angkatan {$thn}: {$jml}\n";
}

echo "\nRincian per Divisi (beserta password default):\n";
$pwMapDisplay = [
    'Basket'     => 'basket',
    'Futsal'     => 'futsal',
    'Badminton'  => 'badminton',
    'Voli'       => 'voli (atau voly/volly)',
    'Catur'      => 'catur',
    'Tenis Meja' => 'tenismeja (atau tenis meja)',
];
foreach ($statsDivisi as $d => $jml) {
    $pwInfo = $pwMapDisplay[$d] ?? strtolower($d);
    echo "  - {$d}: {$jml} (password: {$pwInfo})\n";
}

echo "\nDuplikat identik dilewati (" . count($duplicatesSkipped) . "):\n";
foreach ($duplicatesSkipped as $dup) {
    echo "  * {$dup}\n";
}

echo "\nUsername diberi pembeda karena nama persis sama di sistem (" . count($usernameAdjusted) . "):\n";
foreach ($usernameAdjusted as $adj) {
    echo "  * {$adj}\n";
}
