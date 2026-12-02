<?php
declare(strict_types=1);

class ImageProject
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO image_projects
                (user_id, original_name, original_path, processed_path, file_format, file_size_kb, width, height, edit_params_json)
             VALUES
                (:user_id, :original_name, :original_path, :processed_path, :file_format, :file_size_kb, :width, :height, :edit_params_json)'
        );

        $stmt->execute([
            'user_id' => $data['user_id'] ?? null,
            'original_name' => $data['original_name'],
            'original_path' => $data['original_path'],
            'processed_path' => $data['processed_path'],
            'file_format' => $data['file_format'],
            'file_size_kb' => $data['file_size_kb'],
            'width' => $data['width'],
            'height' => $data['height'],
            'edit_params_json' => $data['edit_params_json'] ?? null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function findByUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, user_id, original_name, original_path, processed_path, file_format, file_size_kb, width, height, edit_params_json, created_at
             FROM image_projects
             WHERE user_id = :user_id
             ORDER BY created_at DESC, id DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function findByIdForUser(int $id, int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, user_id, original_name, original_path, processed_path, file_format, file_size_kb, width, height, edit_params_json, created_at
             FROM image_projects
             WHERE id = :id AND user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function deleteByIdForUser(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM image_projects WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }
}
