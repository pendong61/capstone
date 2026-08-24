<?php

function announcement_get_all(PDO $pdo, int $limit = 50, int $offset = 0): array
{
    $sql = "SELECT a.*, u.full_name AS posted_by_name
            FROM announcements a
            LEFT JOIN users u ON u.user_id = a.posted_by
            ORDER BY a.published_at DESC, a.announcement_id DESC
            LIMIT :row_limit OFFSET :row_offset";
    $statement = $pdo->prepare($sql);
    $statement->bindValue(':row_limit', $limit, PDO::PARAM_INT);
    $statement->bindValue(':row_offset', $offset, PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll();
}

function announcement_count_all(PDO $pdo): int
{
    return (int) $pdo->query("SELECT COUNT(*) FROM announcements")->fetchColumn();
}

function announcement_get_published(PDO $pdo, int $limit = 6): array
{
    $sql = "SELECT a.announcement_id, a.title, a.category, a.body, a.image, a.published_at
            FROM announcements a
            WHERE a.status = 'Published' AND a.published_at <= CURDATE()
            ORDER BY a.published_at DESC, a.announcement_id DESC
            LIMIT :row_limit";
    $statement = $pdo->prepare($sql);
    $statement->bindValue(':row_limit', $limit, PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll();
}

function announcement_find_by_id(PDO $pdo, int $announcementId): ?array
{
    $sql = "SELECT a.*, u.full_name AS posted_by_name
            FROM announcements a
            LEFT JOIN users u ON u.user_id = a.posted_by
            WHERE a.announcement_id = :announcement_id
            LIMIT 1";
    $statement = $pdo->prepare($sql);
    $statement->execute([':announcement_id' => $announcementId]);
    $row = $statement->fetch();
    return $row ?: null;
}

function announcement_create(PDO $pdo, array $data): int
{
    $sql = "INSERT INTO announcements
                (title, category, body, image, status, published_at, posted_by)
            VALUES
                (:title, :category, :body, :image, :status, :published_at, :posted_by)";
    $statement = $pdo->prepare($sql);
    $statement->execute([
        ':title'        => $data['title'],
        ':category'     => $data['category'],
        ':body'         => $data['body'],
        ':image'        => $data['image'] ?: null,
        ':status'       => $data['status'],
        ':published_at' => $data['published_at'],
        ':posted_by'    => $data['posted_by'] ?: null,
    ]);
    return (int) $pdo->lastInsertId();
}

function announcement_update(PDO $pdo, int $announcementId, array $data): bool
{
    $sql = "UPDATE announcements SET
                title = :title,
                category = :category,
                body = :body,
                image = :image,
                status = :status,
                published_at = :published_at
            WHERE announcement_id = :announcement_id";
    $statement = $pdo->prepare($sql);
    return $statement->execute([
        ':title'           => $data['title'],
        ':category'        => $data['category'],
        ':body'            => $data['body'],
        ':image'           => $data['image'] ?: null,
        ':status'          => $data['status'],
        ':published_at'    => $data['published_at'],
        ':announcement_id' => $announcementId,
    ]);
}

function announcement_delete(PDO $pdo, int $announcementId): bool
{
    $statement = $pdo->prepare("DELETE FROM announcements WHERE announcement_id = :announcement_id");
    return $statement->execute([':announcement_id' => $announcementId]);
}

function announcement_form_defaults(): array
{
    return [
        'title'        => '',
        'category'     => 'General',
        'body'         => '',
        'image'        => null,
        'status'       => 'Published',
        'published_at' => date('Y-m-d'),
    ];
}

function announcement_image_url(?string $image): string
{
    if (empty($image)) {
        return '';
    }

    return url(ANNOUNCEMENT_UPLOAD_PATH . basename($image));
}
