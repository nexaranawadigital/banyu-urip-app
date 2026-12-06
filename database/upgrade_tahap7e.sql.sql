USE banyu_urip_db;

ALTER TABLE operational_expenses
    ADD COLUMN expense_group ENUM('field', 'fixed') NOT NULL DEFAULT 'field' AFTER expense_date,
    MODIFY COLUMN category ENUM(
        'bbm',
        'retribusi',
        'tol_parkir',
        'perawatan',
        'operasional_lain',
        'gaji',
        'listrik_utilitas',
        'pajak_kir',
        'angsuran_asuransi',
        'overhead_lain'
    ) NOT NULL DEFAULT 'bbm';