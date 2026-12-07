<?php
/**
 * Helper Mode Bersama untuk Modul Program Kerja dan Modul Agenda
 * Memastikan Program Kerja dan Agenda berbagi fitur lengkap yang identik
 * namun tetap terpisah penuh di database, kode, navigasi, dan dokumen.
 */

function resolve_progja_mode(?string $modeRaw = null): array
{
    $mode = strtolower(trim((string)($modeRaw ?? '')));
    if ($mode === 'agenda') {
        return [
            'mode'                => 'agenda',
            'is_agenda'           => true,
            'kategori'            => 'Agenda',
            'jenis_keg'           => 'Agenda',
            'tipe_absensi'        => 'Agenda',
            'kode_prefix'         => 'AGD-2024-',
            'label'               => 'Agenda',
            'label_lower'         => 'agenda',
            'label_upper'         => 'AGENDA',
            'active_menu'         => 'agenda',
            'doc_prefix_proposal' => 'Proposal_Pengajuan_Agenda_',
            'doc_prefix_lpj'      => 'LPJ_Agenda_',
        ];
    }

    return [
        'mode'                => 'proker',
        'is_agenda'           => false,
        'kategori'            => 'Program Kerja',
        'jenis_keg'           => 'Program Kerja',
        'tipe_absensi'        => 'Program Kerja',
        'kode_prefix'         => 'PRJ-2024-',
        'label'               => 'Program Kerja',
        'label_lower'         => 'program kerja',
        'label_upper'         => 'PROGRAM KERJA',
        'active_menu'         => 'progja',
        'doc_prefix_proposal' => 'Proposal_Pengajuan_',
        'doc_prefix_lpj'      => 'LPJ_Progja_',
    ];
}
