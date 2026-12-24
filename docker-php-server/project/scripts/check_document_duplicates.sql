-- Duplicate document-number pre-check for migration
-- 2026_12_23_110000_add_unique_document_numbers.php
--
-- Usage:
--   mysql -u <user> -p <database> < scripts/check_document_duplicates.sql
--
-- Every statement must return ZERO rows before the migration can add the
-- composite unique indexes. NULL values are allowed by the unique indexes
-- (MySQL/MariaDB compare NULLs as not equal), so nullable ref_no checks skip
-- NULL but still include empty strings, which DO collide.
-- Empty strings / zero prefixes are intentionally included: they are real
-- values and would violate the unique index if duplicated.

-- quotations (parent_id, quotation_prefix_id)
SELECT 'quotations: parent_id + quotation_prefix_id' AS check_name,
       parent_id, quotation_prefix_id, COUNT(*) AS duplicate_count
FROM quotations
GROUP BY parent_id, quotation_prefix_id
HAVING COUNT(*) > 1;

-- invoice_new (parent_id, invoice_prefix_id) - 0 default is included
SELECT 'invoice_new: parent_id + invoice_prefix_id' AS check_name,
       parent_id, invoice_prefix_id, COUNT(*) AS duplicate_count
FROM invoice_new
GROUP BY parent_id, invoice_prefix_id
HAVING COUNT(*) > 1;

-- invoice_new (parent_id, ref_no) - NULLs are allowed
SELECT 'invoice_new: parent_id + ref_no' AS check_name,
       parent_id, ref_no, COUNT(*) AS duplicate_count
FROM invoice_new
WHERE ref_no IS NOT NULL
GROUP BY parent_id, ref_no
HAVING COUNT(*) > 1;

-- receipts (parent_id, receipt_prefix_id) - 0 default is included
SELECT 'receipts: parent_id + receipt_prefix_id' AS check_name,
       parent_id, receipt_prefix_id, COUNT(*) AS duplicate_count
FROM receipts
GROUP BY parent_id, receipt_prefix_id
HAVING COUNT(*) > 1;

-- receipts (parent_id, ref_no) - NULLs are allowed
SELECT 'receipts: parent_id + ref_no' AS check_name,
       parent_id, ref_no, COUNT(*) AS duplicate_count
FROM receipts
WHERE ref_no IS NOT NULL
GROUP BY parent_id, ref_no
HAVING COUNT(*) > 1;

-- credit_note_tax_invoices (parent_id, credit_note_prefix_id) - 0 default is included
SELECT 'credit_note_tax_invoices: parent_id + credit_note_prefix_id' AS check_name,
       parent_id, credit_note_prefix_id, COUNT(*) AS duplicate_count
FROM credit_note_tax_invoices
GROUP BY parent_id, credit_note_prefix_id
HAVING COUNT(*) > 1;

-- credit_note_tax_invoices (parent_id, ref_no) - NULLs are allowed
SELECT 'credit_note_tax_invoices: parent_id + ref_no' AS check_name,
       parent_id, ref_no, COUNT(*) AS duplicate_count
FROM credit_note_tax_invoices
WHERE ref_no IS NOT NULL
GROUP BY parent_id, ref_no
HAVING COUNT(*) > 1;

-- purchase_requests (parent_id, document_no)
SELECT 'purchase_requests: parent_id + document_no' AS check_name,
       parent_id, document_no, COUNT(*) AS duplicate_count
FROM purchase_requests
GROUP BY parent_id, document_no
HAVING COUNT(*) > 1;

-- purchase_orders (parent_id, document_no)
SELECT 'purchase_orders: parent_id + document_no' AS check_name,
       parent_id, document_no, COUNT(*) AS duplicate_count
FROM purchase_orders
GROUP BY parent_id, document_no
HAVING COUNT(*) > 1;

-- goods_receipts (parent_id, reference_no)
SELECT 'goods_receipts: parent_id + reference_no' AS check_name,
       parent_id, reference_no, COUNT(*) AS duplicate_count
FROM goods_receipts
GROUP BY parent_id, reference_no
HAVING COUNT(*) > 1;

-- stock_requisitions (parent_id, requisition_no)
SELECT 'stock_requisitions: parent_id + requisition_no' AS check_name,
       parent_id, requisition_no, COUNT(*) AS duplicate_count
FROM stock_requisitions
GROUP BY parent_id, requisition_no
HAVING COUNT(*) > 1;
