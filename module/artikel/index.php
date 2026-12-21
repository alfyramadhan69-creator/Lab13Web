<section>
    <h2>Daftar Artikel</h2>

    <label for="keyword">Cari artikel</label>
    <input type="search" id="keyword" placeholder="Ketik judul artikel..." autocomplete="off">

    <p id="status" aria-live="polite"></p>
    <div id="article-list" data-api="<?= BASE_URL ?>api/artikel-list.php"></div>
    <nav id="pagination" aria-label="Navigasi halaman"></nav>
</section>

<script src="<?= BASE_URL ?>assets/js/artikel-list.js" defer></script>