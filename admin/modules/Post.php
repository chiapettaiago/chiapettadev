<?php
/**
 * Gerenciador de Posts do Blog
 */

require_once __DIR__ . '/../../db/config.php';
require_once __DIR__ . '/InstagramPublisher.php';

class Post {
    /**
     * Criar novo post
     */
    public static function create($data, $userId) {
        try {
            $slugSource = !empty(trim($data['slug'] ?? '')) ? $data['slug'] : $data['title'];
            $slug = self::generateSlug($slugSource);
            
            // Verificar se slug já existe
            $existing = Database::getInstance()->selectOne('posts', "slug = ?", [$slug]);
            if ($existing) {
                return ['success' => false, 'message' => 'Já existe um post com este título'];
            }

            $publication = self::resolvePublicationState(
                $data['status'] ?? 'draft',
                $data['published_at'] ?? null
            );

            $postData = [
                'title' => $data['title'],
                'slug' => $slug,
                'content' => $data['content'],
                'excerpt' => $data['excerpt'] ?? substr(strip_tags($data['content']), 0, 160),
                'featured_image' => $data['featured_image'] ?? null,
                'author_id' => $userId,
                'status' => $publication['status'],
                'published_at' => $publication['published_at']
            ];

            $postId = Database::getInstance()->insert('posts', $postData);

            // Adicionar tags se fornecidas
            if (!empty($data['tags'])) {
                self::addTags($postId, $data['tags']);
            }

            // Adicionar categorias se fornecidas
            if (!empty($data['categories'])) {
                self::addCategories($postId, $data['categories']);
            }

            if (($postData['status'] ?? 'draft') === 'published') {
                self::syncPublicPage($slug);
                InstagramPublisher::publishPost($postId);
            }

            $message = $postData['status'] === 'scheduled'
                ? 'Post agendado com sucesso'
                : 'Post criado com sucesso';
            return ['success' => true, 'message' => $message, 'id' => $postId];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erro ao criar post: ' . $e->getMessage()];
        }
    }

    /**
     * Atualizar post
     */
    public static function update($postId, $data, $userId) {
        try {
            $post = self::getById($postId);
            if (!$post) {
                return ['success' => false, 'message' => 'Post não encontrado'];
            }

            // Verificar permissão
            if ($post['author_id'] !== $userId && !Auth::hasPermission('admin')) {
                return ['success' => false, 'message' => 'Permissão negada'];
            }

            $slugSource = !empty(trim($data['slug'] ?? '')) ? $data['slug'] : $data['title'];
            $slug = self::generateSlug($slugSource);
            
            // Verificar se novo slug já existe
            if ($slug !== $post['slug']) {
                $existing = Database::getInstance()->selectOne('posts', "slug = ?", [$slug]);
                if ($existing) {
                    return ['success' => false, 'message' => 'Já existe um post com este título'];
                }
            }

            $publication = self::resolvePublicationState(
                $data['status'] ?? $post['status'],
                $data['published_at'] ?? $post['published_at'] ?? null,
                $post['published_at'] ?? null
            );

            $updateData = [
                'title' => $data['title'],
                'slug' => $slug,
                'content' => $data['content'],
                'excerpt' => $data['excerpt'] ?? substr(strip_tags($data['content']), 0, 160),
                'featured_image' => $data['featured_image'] ?? $post['featured_image'],
                'status' => $publication['status'],
                'updated_at' => date('Y-m-d H:i:s'),
                'published_at' => $publication['published_at']
            ];

            Database::getInstance()->update('posts', $updateData, "id = $postId");

            // Atualizar tags
            if (isset($data['tags'])) {
                Database::getInstance()->delete('post_tags', "post_id = $postId");
                if (!empty($data['tags'])) {
                    self::addTags($postId, $data['tags']);
                }
            }

            // Atualizar categorias
            if (isset($data['categories'])) {
                Database::getInstance()->delete('post_categories', "post_id = $postId");
                if (!empty($data['categories'])) {
                    self::addCategories($postId, $data['categories']);
                }
            }

            if ($post['slug'] !== $slug) {
                self::removePublicPage($post['slug']);
            }

            if (($updateData['status'] ?? 'draft') === 'published') {
                self::syncPublicPage($slug);
                InstagramPublisher::publishPost($postId);
            } else {
                self::removePublicPage($slug);
            }

            $message = $updateData['status'] === 'scheduled'
                ? 'Agendamento atualizado com sucesso'
                : 'Post atualizado com sucesso';
            return ['success' => true, 'message' => $message];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erro ao atualizar post: ' . $e->getMessage()];
        }
    }

    /**
     * Obter post por ID
     */
    public static function getById($postId) {
        $post = Database::getInstance()->selectOne('posts', "id = ?", [$postId]);
        if (!$post) return null;

        $post['tags'] = self::getTags($postId);
        $post['categories'] = self::getCategories($postId);
        $post['author'] = Database::getInstance()->selectOne('users', "id = {$post['author_id']}");

        return $post;
    }

    /**
     * Obter post por slug
     */
    public static function getBySlug($slug) {
        $post = Database::getInstance()->selectOne('posts', "slug = ?", [$slug]);
        if (!$post) return null;

        if ($post['status'] !== 'published') return null;

        Database::getInstance()->query(
            'UPDATE posts SET views = COALESCE(views, 0) + 1, updated_at = updated_at WHERE id = ?',
            [$post['id']]
        );

        $post['tags'] = self::getTags($post['id']);
        $post['categories'] = self::getCategories($post['id']);
        $post['author'] = Database::getInstance()->selectOne('users', "id = {$post['author_id']}");

        return $post;
    }

    /**
     * Listar posts
     */
    public static function getList($filters = []) {
        $where = ['1=1'];
        $params = [];
        
        if (!empty($filters['status'])) {
            $where[] = 'p.status = ?';
            $params[] = (string) $filters['status'];
        }

        if (($filters['category_slug'] ?? '') !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM post_categories cats JOIN categories topic ON topic.id=cats.category_id
                WHERE cats.post_id=p.id AND topic.slug=?)';
            $params[] = $filters['category_slug'];
        }

        if (!empty($filters['author_id'])) {
            $where[] = 'p.author_id = ?';
            $params[] = intval($filters['author_id']);
        }

        if (!empty($filters['search'])) {
            $search = '%' . trim((string) $filters['search']) . '%';
            $where[] = '(p.title LIKE ? OR p.excerpt LIKE ? OR p.content LIKE ?
                OR EXISTS (
                    SELECT 1 FROM post_tags pt
                    JOIN tags t ON t.id = pt.tag_id
                    WHERE pt.post_id = p.id AND t.name LIKE ?
                )
                OR EXISTS (
                    SELECT 1 FROM post_categories pc
                    JOIN categories c ON c.id = pc.category_id
                    WHERE pc.post_id = p.id AND c.name LIKE ?
                ))';
            array_push($params, $search, $search, $search, $search, $search);
        }

        $sql = 'SELECT p.* FROM posts p WHERE ' . implode(' AND ', $where)
            . ' ORDER BY p.published_at DESC, p.created_at DESC';

        if (!empty($filters['limit'])) {
            $sql .= ' LIMIT ' . max(1, intval($filters['limit']));
            if (isset($filters['offset'])) $sql .= ' OFFSET ' . max(0, (int)$filters['offset']);
        }

        return Database::getInstance()->query($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Publicar posts cujo horário agendado já chegou.
     */
    public static function publishScheduled() {
        $db = Database::getInstance();
        $duePosts = $db->query(
            "SELECT id, slug FROM posts
             WHERE status = 'scheduled' AND published_at IS NOT NULL AND published_at <= NOW()
             ORDER BY published_at ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
        $published = [];

        foreach ($duePosts as $post) {
            $statement = $db->query(
                "UPDATE posts SET status = 'published', updated_at = NOW()
                 WHERE id = ? AND status = 'scheduled' AND published_at <= NOW()",
                [(int) $post['id']]
            );
            if ($statement->rowCount() !== 1) {
                continue;
            }

            self::syncPublicPage($post['slug']);
            $instagram = InstagramPublisher::publishPost((int) $post['id']);
            $published[] = [
                'id' => (int) $post['id'],
                'slug' => $post['slug'],
                'instagram' => $instagram
            ];
        }

        return $published;
    }

    /**
     * Deletar post
     */
    public static function delete($postId, $userId) {
        try {
            $post = self::getById($postId);
            if (!$post) {
                return ['success' => false, 'message' => 'Post não encontrado'];
            }

            if ((int) $post['author_id'] !== (int) $userId && !Auth::hasPermission('admin')) {
                return ['success' => false, 'message' => 'Permissão negada'];
            }

            $postId = (int) $postId;
            $db = Database::getInstance();
            $pdo = $db->getPDO();
            $publicUrl = '/blog/' . $post['slug'] . '/';

            $pdo->beginTransaction();
            try {
                // Explicit cleanup also supports older schemas without cascading keys.
                $db->query('DELETE FROM post_tags WHERE post_id = ?', [$postId]);
                $db->query('DELETE FROM post_categories WHERE post_id = ?', [$postId]);
                $db->query('DELETE FROM comments WHERE post_slug = ?', [$post['slug']]);
                $db->query(
                    'DELETE FROM site_items WHERE section = ? AND (primary_url = ? OR secondary_url = ?)',
                    ['blog', $publicUrl, $publicUrl]
                );

                if ($db->tableExists('post_autosaves')) {
                    $db->query('DELETE FROM post_autosaves WHERE post_id = ?', [$postId]);
                }

                $db->query('DELETE FROM posts WHERE id = ?', [$postId]);
                $pdo->commit();
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }

            self::removePublicPage($post['slug']);

            return ['success' => true, 'message' => 'Post excluído com sucesso'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erro ao deletar post: ' . $e->getMessage()];
        }
    }

    /**
     * Gerar slug a partir do título
     */
    private static function generateSlug($title) {
        $slug = iconv('UTF-8', 'ASCII//TRANSLIT', $title);
        $slug = preg_replace('/[^a-z0-9]+/i', '-', $slug);
        $slug = trim($slug, '-');
        $slug = strtolower($slug);
        return $slug;
    }

    /**
     * Sincronizar página pública do post
     */
    private static function syncPublicPage($slug) {
        $slug = self::normalizeSlug($slug);
        if ($slug === '') {
            return;
        }

        $dir = __DIR__ . '/../../blog/' . $slug;
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $index = $dir . '/index.php';
        $content = "<?php\n// Generated by admin/modules/Post.php\n\$blogPostSlug = '" . addslashes($slug) . "';\nrequire __DIR__ . '/../../templates/blog-post.php';\n";
        file_put_contents($index, $content);
    }

    /**
     * Remover página pública gerada do post
     */
    private static function removePublicPage($slug) {
        $slug = self::normalizeSlug($slug);
        if ($slug === '') {
            return;
        }

        $index = __DIR__ . '/../../blog/' . $slug . '/index.php';

        if (is_file($index)) {
            unlink($index);
            @rmdir(dirname($index));
        }
    }

    /**
     * Normalizar slug para caminho público
     */
    private static function normalizeSlug($value) {
        $slug = iconv('UTF-8', 'ASCII//TRANSLIT', trim($value ?? ''));
        $slug = preg_replace('/[^a-z0-9]+/i', '-', $slug);
        $slug = trim($slug, '-');
        return strtolower($slug);
    }

    private static function resolvePublicationState($status, $value = null, $fallback = null) {
        $status = in_array($status, ['draft', 'scheduled', 'published'], true) ? $status : 'draft';
        if ($status === 'draft') {
            return ['status' => 'draft', 'published_at' => null];
        }

        $normalized = self::normalizeDateTime($value);
        if (!$normalized && !empty($fallback)) {
            $normalized = self::normalizeDateTime($fallback);
        }

        if ($status === 'published' && $normalized && strtotime($normalized) > time()) {
            $status = 'scheduled';
        }

        if ($status === 'scheduled') {
            if (!$normalized) {
                throw new InvalidArgumentException('Informe a data e o horário da publicação agendada');
            }
            if (strtotime($normalized) <= time()) {
                throw new InvalidArgumentException('O horário do agendamento precisa estar no futuro');
            }
            return ['status' => 'scheduled', 'published_at' => $normalized];
        }

        return [
            'status' => 'published',
            'published_at' => $normalized ?: date('Y-m-d H:i:s')
        ];
    }

    private static function normalizeDateTime($value) {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $value = str_replace('T', ' ', $value);
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $value)) {
            $value .= ':00';
        }

        $timestamp = strtotime($value);
        return $timestamp ? date('Y-m-d H:i:s', $timestamp) : null;
    }

    /**
     * Adicionar tags a um post
     */
    private static function addTags($postId, $tags) {
        if (is_string($tags)) {
            $tags = explode(',', $tags);
        }

        foreach ($tags as $tagName) {
            $tagName = trim($tagName);
            if (empty($tagName)) continue;

            // Verificar ou criar tag
            $tag = Database::getInstance()->selectOne('tags', "name = ?", [$tagName]);
            if (!$tag) {
                $tagSlug = self::generateSlug($tagName);
                $tagId = Database::getInstance()->insert('tags', [
                    'name' => $tagName,
                    'slug' => $tagSlug
                ]);
            } else {
                $tagId = $tag['id'];
            }

            // Adicionar relacionamento
            Database::getInstance()->insert('post_tags', [
                'post_id' => $postId,
                'tag_id' => $tagId
            ]);
        }
    }

    /**
     * Obter tags de um post
     */
    private static function getTags($postId) {
        $result = Database::getInstance()->query(
            "SELECT t.* FROM tags t 
             JOIN post_tags pt ON t.id = pt.tag_id 
             WHERE pt.post_id = ?",
            [$postId]
        );
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Adicionar categorias a um post
     */
    private static function addCategories($postId, $categories) {
        if (is_string($categories)) {
            $categories = explode(',', $categories);
        }

        foreach ($categories as $categoryId) {
            $categoryId = intval(trim((string) $categoryId));
            if ($categoryId <= 0 || !Database::getInstance()->selectOne('categories', 'id = ?', [$categoryId])) {
                continue;
            }

            Database::getInstance()->insert('post_categories', [
                'post_id' => $postId,
                'category_id' => $categoryId
            ]);
        }
    }

    /**
     * Obter categorias de um post
     */
    private static function getCategories($postId) {
        $result = Database::getInstance()->query(
            "SELECT c.* FROM categories c 
             JOIN post_categories pc ON c.id = pc.category_id 
             WHERE pc.post_id = ?",
            [$postId]
        );
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
