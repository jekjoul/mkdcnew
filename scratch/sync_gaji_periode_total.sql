-- ============================================================================
-- SINKRONISASI TOTAL BEBAN PENGGAJIAN (gaji_periode.total_pengeluaran)
-- Idempoten: Aman dijalankan berulang kali di lingkungan production
-- ============================================================================

UPDATE gaji_periode p
SET p.total_pengeluaran = COALESCE(
    (SELECT SUM(s.gaji_bersih) FROM gaji_slip s WHERE s.id_periode = p.id_periode), 
    0
);
