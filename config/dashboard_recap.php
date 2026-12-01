<?php

return [
    'as_of' => '01 Desember 2026',
    'sources' => [
        'global' => 'Rekap ITTAMA · Pengawasan APIP',
        'units' => 'Rekap masing-masing unit kerja',
    ],
    'available' => true,
    'analytics' => [
        'totals' => [
            'findings' => 303,
            'recommendations' => 369,
            'amount' => '82708806967.25',
            'statuses' => [
                'SS' => [
                    'count' => 249,
                    'amount' => '57234806510.99',
                ],
                'BSS' => [
                    'count' => 42,
                    'amount' => '13903033489.31',
                ],
                'BTL' => [
                    'count' => 78,
                    'amount' => '11570966967.60',
                ],
            ],
        ],
        'rows' => [
            0 => [
                'year' => 2020,
                'findings' => 18,
                'recommendations' => 28,
                'amount' => '3580035195.00',
                'statuses' => [
                    'SS' => [
                        'count' => 18,
                        'amount' => '3549749740.00',
                    ],
                    'BSS' => [
                        'count' => 2,
                        'amount' => '0.00',
                    ],
                    'BTL' => [
                        'count' => 8,
                        'amount' => '30285455.00',
                    ],
                ],
            ],
            1 => [
                'year' => 2021,
                'findings' => 94,
                'recommendations' => 124,
                'amount' => '22965152572.67',
                'statuses' => [
                    'SS' => [
                        'count' => 73,
                        'amount' => '12562199498.07',
                    ],
                    'BSS' => [
                        'count' => 11,
                        'amount' => '5077877345.00',
                    ],
                    'BTL' => [
                        'count' => 40,
                        'amount' => '5325075729.60',
                    ],
                ],
            ],
            2 => [
                'year' => 2022,
                'findings' => 56,
                'recommendations' => 65,
                'amount' => '31028841300.22',
                'statuses' => [
                    'SS' => [
                        'count' => 37,
                        'amount' => '19199010459.26',
                    ],
                    'BSS' => [
                        'count' => 7,
                        'amount' => '7013648462.96',
                    ],
                    'BTL' => [
                        'count' => 21,
                        'amount' => '4816182378.00',
                    ],
                ],
            ],
            3 => [
                'year' => 2023,
                'findings' => 58,
                'recommendations' => 63,
                'amount' => '8311542742.96',
                'statuses' => [
                    'SS' => [
                        'count' => 49,
                        'amount' => '6167466400.96',
                    ],
                    'BSS' => [
                        'count' => 8,
                        'amount' => '1029958342.00',
                    ],
                    'BTL' => [
                        'count' => 6,
                        'amount' => '1114118000.00',
                    ],
                ],
            ],
            4 => [
                'year' => 2024,
                'findings' => 51,
                'recommendations' => 63,
                'amount' => '14096732615.01',
                'statuses' => [
                    'SS' => [
                        'count' => 53,
                        'amount' => '13388244869.59',
                    ],
                    'BSS' => [
                        'count' => 7,
                        'amount' => '423182341.07',
                    ],
                    'BTL' => [
                        'count' => 3,
                        'amount' => '285305405.00',
                    ],
                ],
            ],
            5 => [
                'year' => 2025,
                'findings' => 26,
                'recommendations' => 26,
                'amount' => '2726502541.39',
                'statuses' => [
                    'SS' => [
                        'count' => 19,
                        'amount' => '2368135543.11',
                    ],
                    'BSS' => [
                        'count' => 7,
                        'amount' => '358366998.28',
                    ],
                    'BTL' => [
                        'count' => 0,
                        'amount' => '0.00',
                    ],
                ],
            ],
        ],
    ],
    // DashboardRecapController meneruskan bagian ini sebagai props globalAnalytics ke pages/Dashboard.vue.
    // Kartu total, distribusi global, dan tabel tahunan memakai analytics di atas, bukan global_analytics.
    'global_analytics' => [
        // Grafik "Status Saran Per Unit Kerja": components/dashboard/DashboardUnitChart.vue.
        // Baris diurutkan berdasarkan recommendations terbesar; mapping contoh berikut berlaku untuk seluruh unit.
        'units' => [
            0 => [
                'findings' => 140, // Metadata jumlah temuan; tidak ditampilkan pada grafik unit saat ini.
                'recommendations' => 178, // Label "Total saran" dan dasar pengurutan unit.
                'amount' => '28167659239.00', // Metadata nominal unit; tidak ditampilkan pada grafik unit saat ini.
                // count menentukan panjang segmen SS/BSS/BTL dan angka legenda; amount belum dipakai grafik unit.
                'statuses' => [
                    'SS' => [
                        'count' => 143,
                        'amount' => '24317960397.00',
                    ],
                    'BSS' => [
                        'count' => 20,
                        'amount' => '1661617250.00',
                    ],
                    'BTL' => [
                        'count' => 15,
                        'amount' => '2188081592.00',
                    ],
                ],
                'unit_id' => 1, // Key unik baris grafik pada dataset statis ini.
                'unit' => 'Kedeputian Bidang Penanganan Darurat/D3', // Nama unit pada judul baris grafik.
                'completed_percent' => 80.34, // Label "% SS": SS.count / recommendations * 100; perbarui manual.
                'unfinished' => 35, // Metadata belum selesai: BSS.count + BTL.count; belum ditampilkan grafik unit.
            ],
            1 => [
                'findings' => 107,
                'recommendations' => 120,
                'amount' => '31068851240.00',
                'statuses' => [
                    'SS' => [
                        'count' => 70,
                        'amount' => '17970025503.00',
                    ],
                    'BSS' => [
                        'count' => 14,
                        'amount' => '5862410054.00',
                    ],
                    'BTL' => [
                        'count' => 35,
                        'amount' => '7206415684.00',
                    ],
                ],
                'unit_id' => 2,
                'unit' => 'Kedeputian Bidang Logistik dan Peralatan/D5',
                'completed_percent' => 58.82,
                'unfinished' => 62,
            ],
            2 => [
                'findings' => 3,
                'recommendations' => 4,
                'amount' => '17420189.00',
                'statuses' => [
                    'SS' => [
                        'count' => 4,
                        'amount' => '17420189.00',
                    ],
                    'BSS' => [
                        'count' => 0,
                        'amount' => '0.00',
                    ],
                    'BTL' => [
                        'count' => 0,
                        'amount' => '0.00',
                    ],
                ],
                'unit_id' => 3,
                'unit' => 'Biro Perencanaan',
                'completed_percent' => 100.0,
                'unfinished' => 0,
            ],
            3 => [
                'findings' => 21,
                'recommendations' => 31,
                'amount' => '3050946438.00',
                'statuses' => [
                    'SS' => [
                        'count' => 10,
                        'amount' => '66503800.00',
                    ],
                    'BSS' => [
                        'count' => 3,
                        'amount' => '2963590946.00',
                    ],
                    'BTL' => [
                        'count' => 18,
                        'amount' => '20851692.00',
                    ],
                ],
                'unit_id' => 4,
                'unit' => 'Biro SDM dan Umum',
                'completed_percent' => 32.26,
                'unfinished' => 21,
            ],
            4 => [
                'findings' => 11,
                'recommendations' => 12,
                'amount' => '5784009996.00',
                'statuses' => [
                    'SS' => [
                        'count' => 3,
                        'amount' => '841717320.00',
                    ],
                    'BSS' => [
                        'count' => 5,
                        'amount' => '3303280608.00',
                    ],
                    'BTL' => [
                        'count' => 3,
                        'amount' => '1592500000.00',
                    ],
                ],
                'unit_id' => 5,
                'unit' => 'Pusat Kesehatan Kementerian Kesehatan (Puskris)',
                'completed_percent' => 25.0,
                'unfinished' => 9,
            ],
            5 => [
                'findings' => 2,
                'recommendations' => 2,
                'amount' => '814601662.00',
                'statuses' => [
                    'SS' => [
                        'count' => 1,
                        'amount' => '251483662.00',
                    ],
                    'BSS' => [
                        'count' => 0,
                        'amount' => '0.00',
                    ],
                    'BTL' => [
                        'count' => 1,
                        'amount' => '563118000.00',
                    ],
                ],
                'unit_id' => 6,
                'unit' => 'Pusdalops/Direktorat Koordinasi Pengendalian Operasi Darurat',
                'completed_percent' => 50.0,
                'unfinished' => 1,
            ],
            6 => [
                'findings' => 6,
                'recommendations' => 6,
                'amount' => '34135000.00',
                'statuses' => [
                    'SS' => [
                        'count' => 6,
                        'amount' => '34135000.00',
                    ],
                    'BSS' => [
                        'count' => 0,
                        'amount' => '0.00',
                    ],
                    'BTL' => [
                        'count' => 0,
                        'amount' => '0.00',
                    ],
                ],
                'unit_id' => 7,
                'unit' => 'Deputi Bidang Pencegahan',
                'completed_percent' => 100.0,
                'unfinished' => 0,
            ],
            7 => [
                'findings' => 2,
                'recommendations' => 5,
                'amount' => '112134631.00',
                'statuses' => [
                    'SS' => [
                        'count' => 3,
                        'amount' => '0.00',
                    ],
                    'BSS' => [
                        'count' => 2,
                        'amount' => '112134631.00',
                    ],
                    'BTL' => [
                        'count' => 0,
                        'amount' => '0.00',
                    ],
                ],
                'unit_id' => 8,
                'unit' => 'Deputi Bidang Rehabilitasi dan Rekontruksi/RR',
                'completed_percent' => 60.0,
                'unfinished' => 2,
            ],
            8 => [
                'findings' => 9,
                'recommendations' => 9,
                'amount' => '13624923572.00',
                'statuses' => [
                    'SS' => [
                        'count' => 3,
                        'amount' => '13624923572.00',
                    ],
                    'BSS' => [
                        'count' => 0,
                        'amount' => '0.00',
                    ],
                    'BTL' => [
                        'count' => 6,
                        'amount' => '0.00',
                    ],
                ],
                'unit_id' => 9,
                'unit' => 'Pusdatinkomben',
                'completed_percent' => 33.33,
                'unfinished' => 6,
            ],
            9 => [
                'findings' => 1,
                'recommendations' => 1,
                'amount' => '0.00',
                'statuses' => [
                    'SS' => [
                        'count' => 1,
                        'amount' => '0.00',
                    ],
                    'BSS' => [
                        'count' => 0,
                        'amount' => '0.00',
                    ],
                    'BTL' => [
                        'count' => 0,
                        'amount' => '0.00',
                    ],
                ],
                'unit_id' => 10,
                'unit' => 'Sestama',
                'completed_percent' => 100.0,
                'unfinished' => 0,
            ],
        ],
        // DashboardQueueChart: jumlah per tahap (awaiting_evidence, pic_revision, awaiting_verification,
        // awaiting_validation, verifier_revision). null berarti tidak tersedia; controller mengirim [].
        'queues' => null,
        // DashboardAgeChart menerima baris {name, range, value}; null berarti belum ada data umur/sisa waktu.
        // Kedua grafik ini disembunyikan saat mode rekap (!recap), meskipun datanya kelak diisi.
        'ageBuckets' => null,
    ],
];
