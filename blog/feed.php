<?php
require_once __DIR__ . '/../admin/modules/Post.php';
header('Content-Type: application/rss+xml; charset=UTF-8');

function feed_xml($value) {
    return htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

$posts = Post::getList(['status' => 'published', 'limit' => 50]);
echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
<title>Blog ChiapettaDev</title>
<link>https://chiapettadev.me/blog/</link>
<description>Artigos sobre desenvolvimento web, Python, Linux, inteligência artificial, carreira e tecnologia.</description>
<language>pt-BR</language>
<atom:link href="https://chiapettadev.me/blog/feed.xml" rel="self" type="application/rss+xml"/>
<?php foreach ($posts as $post): $url = 'https://chiapettadev.me/blog/' . rawurlencode($post['slug'] ?? '') . '/'; ?>
<item>
<title><?= feed_xml($post['title'] ?? '') ?></title>
<link><?= feed_xml($url) ?></link>
<guid isPermaLink="true"><?= feed_xml($url) ?></guid>
<description><?= feed_xml($post['excerpt'] ?? mb_substr(trim(strip_tags($post['content'] ?? '')), 0, 300)) ?></description>
<?php if (!empty($post['published_at'])): ?><pubDate><?= feed_xml(date(DATE_RSS, strtotime($post['published_at']))) ?></pubDate><?php endif; ?>
</item>
<?php endforeach; ?>
</channel>
</rss>
