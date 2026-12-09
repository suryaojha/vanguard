<?php
declare(strict_types=1);
require_once __DIR__.'/layout.php';
$pdo=db();$slug=(string)($_GET['slug']??'');
$post=null;
if($slug!==''){$q=$pdo->prepare("SELECT * FROM blogs WHERE slug=? AND is_published=1");$q->execute([$slug]);$post=$q->fetch()?:null;
  if(!$post){http_response_code(404);}}
vg_layout_start($post?$post['title']:'News & Articles','blog');
if($slug!==''): ?>
<div class="page-hero"><div class="wrap"><?php if($post): ?><div style="font-size:.7rem;font-weight:800;color:var(--gold);letter-spacing:.1em;text-transform:uppercase"><?=e($post['type'])?> · <?=e($post['published_at']?date('d M Y',strtotime($post['published_at'])):'')?></div><h1><?=e($post['title'])?></h1><?php else: ?><h1>Post not found</h1><?php endif; ?></div></div>
<div class="section"><div class="wrap" style="max-width:820px">
<?php if($post): ?>
  <?php if($post['featured_image']): ?><img src="<?=e($post['featured_image'])?>" alt="" style="width:100%;border-radius:14px;margin-bottom:1.5rem"><?php endif; ?>
  <div style="font-size:1rem;line-height:1.9;color:var(--text)"><?=nl2br(e($post['content']))?></div>
<?php else: ?><div class="card"><p>This article is unavailable.</p></div><?php endif; ?>
  <p style="margin-top:2rem"><a class="btn btn-ghost" href="<?=app_url('/blog')?>">← All posts</a></p>
</div></div>
<?php else:
  $rows=$pdo->query("SELECT title,slug,excerpt,type,featured_image,published_at FROM blogs WHERE is_published=1 ORDER BY published_at DESC LIMIT 60")->fetchAll(); ?>
<div class="page-hero"><div class="wrap"><h1>News &amp; <span class="gold">Articles</span></h1><p>Investment insights, project updates and announcements from the Vanguard team.</p></div></div>
<div class="section"><div class="wrap">
<?php if($rows): ?><div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1.25rem">
  <?php foreach($rows as $r): ?><a class="card" href="<?=app_url('/blog/'.$r['slug'])?>" style="padding:0;overflow:hidden;display:block"><?php if($r['featured_image']): ?><img src="<?=e($r['featured_image'])?>" alt="" style="width:100%;aspect-ratio:16/9;object-fit:cover"><?php endif; ?><div style="padding:1.25rem"><div style="font-size:.68rem;font-weight:800;color:var(--gold);text-transform:uppercase;letter-spacing:.08em"><?=e($r['type'])?></div><div style="font-weight:800;margin:.35rem 0"><?=e($r['title'])?></div><p style="font-size:.85rem;color:var(--muted);margin:0"><?=e(mb_substr((string)$r['excerpt'],0,130))?></p></div></a><?php endforeach; ?>
</div><?php else: ?><div class="card"><p>Articles will be published here by the Vanguard team.</p></div><?php endif; ?>
</div></div>
<?php endif;
vg_layout_end();
