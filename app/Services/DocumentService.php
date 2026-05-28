<?php
/**
 * DocumentService — digital document upload, review, and tracking
 */
class DocumentService
{
    /**
     * Upload a document file for an employee.
     * Returns the new document record ID.
     */
    public static function upload(array $file, int $employeeId, string $documentType, int $uploadedBy): int
    {
        // Validate MIME type
        $finfo    = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        if (!in_array($mimeType, ALLOWED_MIME_TYPES, true)) {
            throw new InvalidArgumentException('Invalid file type. Only PDF, JPG, and PNG are allowed.');
        }

        // Validate file size
        if ($file['size'] > UPLOAD_MAX_SIZE) {
            throw new InvalidArgumentException('File size exceeds the 10 MB limit.');
        }

        // Validate document type
        $validTypes = array_keys(DOCUMENT_TYPE_LABELS);
        if (!in_array($documentType, $validTypes, true)) {
            throw new InvalidArgumentException('Invalid document type.');
        }

        // Validate employee exists
        $emp = Database::fetchOne('SELECT id FROM employees WHERE id = ?', [$employeeId]);
        if (!$emp) {
            throw new InvalidArgumentException('Employee not found.');
        }

        // Generate UUID filename
        $ext      = self::mimeToExt($mimeType);
        $uuid     = uuid4();
        $dir      = UPLOAD_PATH . '/' . $employeeId;
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $storedPath = $dir . '/' . $uuid . '.' . $ext;

        if (!move_uploaded_file($file['tmp_name'], $storedPath)) {
            throw new RuntimeException('Failed to store the uploaded file.');
        }

        // Insert record
        Database::execute(
            'INSERT INTO document_submissions
             (employee_id, document_type, file_path, file_name, file_size, mime_type, status, uploaded_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $employeeId,
                $documentType,
                $storedPath,
                $file['name'],
                $file['size'],
                $mimeType,
                'pending',
                $uploadedBy,
            ]
        );

        return (int) Database::lastInsertId();
    }

    /**
     * Approve a document.
     */
    public static function approve(int $documentId, int $reviewerId): void
    {
        $doc = self::findById($documentId);
        if (!$doc) throw new InvalidArgumentException('Document not found.');
        if ($doc['status'] !== 'pending') {
            throw new LogicException('Only pending documents can be approved.');
        }
        Database::execute(
            'UPDATE document_submissions SET status=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?',
            ['approved', $reviewerId, $documentId]
        );
    }

    /**
     * Reject a document with a required reason.
     */
    public static function reject(int $documentId, int $reviewerId, string $reason): void
    {
        if (empty(trim($reason))) {
            throw new InvalidArgumentException('A rejection reason is required.');
        }
        $doc = self::findById($documentId);
        if (!$doc) throw new InvalidArgumentException('Document not found.');
        if ($doc['status'] !== 'pending') {
            throw new LogicException('Only pending documents can be rejected.');
        }
        Database::execute(
            'UPDATE document_submissions SET status=?, reviewed_by=?, reviewed_at=NOW(), rejection_reason=? WHERE id=?',
            ['rejected', $reviewerId, $reason, $documentId]
        );
    }

    /**
     * Find a document by ID.
     */
    public static function findById(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT ds.*, e.first_name, e.last_name, e.employee_id AS emp_code,
                    u.full_name AS reviewer_name, up.full_name AS uploader_name
             FROM document_submissions ds
             JOIN employees e ON e.id = ds.employee_id
             LEFT JOIN users u  ON u.id  = ds.reviewed_by
             LEFT JOIN users up ON up.id = ds.uploaded_by
             WHERE ds.id = ?',
            [$id]
        );
    }

    /**
     * List all documents for an employee.
     */
    public static function listByEmployee(int $employeeId): array
    {
        return Database::fetchAll(
            'SELECT ds.*, u.full_name AS reviewer_name, up.full_name AS uploader_name
             FROM document_submissions ds
             LEFT JOIN users u  ON u.id  = ds.reviewed_by
             LEFT JOIN users up ON up.id = ds.uploaded_by
             WHERE ds.employee_id = ?
             ORDER BY ds.created_at DESC',
            [$employeeId]
        );
    }

    /**
     * List ALL documents without pagination (for exports/reports).
     */
    public static function listAllForExport(array $filters = []): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filters['employee_id'])) {
            $where[]  = 'ds.employee_id = ?';
            $params[] = (int) $filters['employee_id'];
        }
        if (!empty($filters['document_type'])) {
            $where[]  = 'ds.document_type = ?';
            $params[] = $filters['document_type'];
        }
        if (!empty($filters['status'])) {
            $where[]  = 'ds.status = ?';
            $params[] = $filters['status'];
        }

        $whereStr = implode(' AND ', $where);
        return Database::fetchAll(
            "SELECT ds.*, e.first_name, e.last_name, e.employee_id AS emp_code,
                    u.full_name AS reviewer_name, up.full_name AS uploader_name
             FROM document_submissions ds
             JOIN employees e ON e.id = ds.employee_id
             LEFT JOIN users u  ON u.id  = ds.reviewed_by
             LEFT JOIN users up ON up.id = ds.uploaded_by
             WHERE {$whereStr}
             ORDER BY ds.created_at DESC",
            $params
        );
    }

    /**
     * List documents with optional filters and pagination.
     */
    public static function listAll(array $filters = [], int $page = 1): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filters['employee_id'])) {
            $where[]  = 'ds.employee_id = ?';
            $params[] = (int) $filters['employee_id'];
        }
        if (!empty($filters['document_type'])) {
            $where[]  = 'ds.document_type = ?';
            $params[] = $filters['document_type'];
        }
        if (!empty($filters['status'])) {
            $where[]  = 'ds.status = ?';
            $params[] = $filters['status'];
        }

        $whereStr = implode(' AND ', $where);
        $total    = (int) Database::fetchOne(
            "SELECT COUNT(*) AS cnt FROM document_submissions ds WHERE {$whereStr}",
            $params
        )['cnt'];

        $offset = page_offset($page);
        $data   = Database::fetchAll(
            "SELECT ds.*, e.first_name, e.last_name, e.employee_id AS emp_code,
                    u.full_name AS reviewer_name, up.full_name AS uploader_name
             FROM document_submissions ds
             JOIN employees e ON e.id = ds.employee_id
             LEFT JOIN users u  ON u.id  = ds.reviewed_by
             LEFT JOIN users up ON up.id = ds.uploaded_by
             WHERE {$whereStr}
             ORDER BY ds.created_at DESC
             LIMIT " . PAGINATION_LIMIT . " OFFSET {$offset}",
            $params
        );

        return ['data' => $data, 'total' => $total];
    }

    /**
     * Get document completeness checklist for an employee.
     */
    public static function getCompleteness(int $employeeId, string $retirementType): array
    {
        $required = $retirementType === 'mandatory' ? REQUIRED_DOCS_MANDATORY : REQUIRED_DOCS_OPTIONAL;

        // Get latest approved/pending/rejected doc per type
        $submitted = Database::fetchAll(
            'SELECT document_type, status
             FROM document_submissions
             WHERE employee_id = ?
             ORDER BY created_at DESC',
            [$employeeId]
        );

        // Build a map: doc_type => best status (approved > pending > rejected)
        $statusMap = [];
        $priority  = ['approved' => 3, 'pending' => 2, 'rejected' => 1];
        foreach ($submitted as $row) {
            $type = $row['document_type'];
            if (!isset($statusMap[$type]) || ($priority[$row['status']] ?? 0) > ($priority[$statusMap[$type]] ?? 0)) {
                $statusMap[$type] = $row['status'];
            }
        }

        $checklist = [];
        $allApproved = true;
        foreach ($required as $docType) {
            $status = $statusMap[$docType] ?? 'missing';
            if ($status !== 'approved') $allApproved = false;
            $checklist[] = [
                'document_type' => $docType,
                'label'         => doc_type_label($docType),
                'status'        => $status,
            ];
        }

        $approved = count(array_filter($checklist, fn($c) => $c['status'] === 'approved'));
        $total    = count($checklist);

        return [
            'checklist'   => $checklist,
            'complete'    => $allApproved,
            'approved'    => $approved,
            'total'       => $total,
            'percentage'  => $total > 0 ? round(($approved / $total) * 100) : 0,
        ];
    }

    // ─── Private helpers ──────────────────────────────────────

    private static function mimeToExt(string $mime): string
    {
        return match ($mime) {
            'application/pdf' => 'pdf',
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            default           => 'bin',
        };
    }
}
