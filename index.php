
<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require __DIR__.'/app.php';

$systems = db()->query('SELECT * FROM systems ORDER BY sort_order,id')->fetchAll();

header_html('Home');
?>

<section class="hero">
    <div class="eyebrow">
        <i class="dot"></i>
        COMMUNITY RESOURCE HUB · <?=count($systems)?> SYSTEMS
    </div>

    <h1>SOLOPLAYER <span>SYSTEMS</span></h1>

    <div class="muted">
        Useful tools, setup guides and troubleshooting resources.
    </div>

    <div class="chips">
        <span class="chip">⚡ Helpful guides</span>
        <span class="chip">◈ Curated resources</span>
        <span class="chip">↻ Updated regularly</span>
    </div>
</section>

<div class="sectionbar" id="systems">
    <strong>
        ▣ &nbsp; Systems
        <span class="muted"><?=count($systems)?></span>
    </strong>

    <input
        class="search"
        id="search"
        placeholder="⌕ Search systems..."
        oninput="filterCards()"
    >
</div>

<div class="grid" id="systemGrid">

<?php foreach($systems as $s): ?>

    <article class="card"
        data-search="<?=e(strtolower($s['title'].' '.$s['subtitle']))?>">

        <div class="cardtop">
            <span class="ico"><?=e($s['icon'])?></span>

            <span class="status <?=((int)$s['featured']===1?'featured':'')?>">
                <?=e($s['featured']?'FEATURED':$s['status'])?>
            </span>
        </div>

        <h2><?=e($s['title'])?></h2>

        <p><?=e($s['subtitle'])?></p>

        <a class="open" href="system.php?slug=<?=urlencode($s['slug'])?>">
            Open System →
        </a>

    </article>

<?php endforeach; ?>

</div>

<script>
function filterCards() {
    let q = document.getElementById('search').value.toLowerCase();

    document.querySelectorAll('#systemGrid article').forEach(c => {
        c.style.display = c.dataset.search.includes(q) ? '' : 'none';
    });
}
</script>

<?php footer_html(); ?>
