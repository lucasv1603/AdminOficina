<?php
/** Parcial de un post-it. Espera $note y la sesión activa. */
$noteCanEdit = (int)$note['user_id'] === (int)$_SESSION['user']['id'] || ($_SESSION['user']['role'] ?? '') === 'admin';
$noteColor = in_array($note['color'], BoardNote::COLORS, true) ? $note['color'] : 'yellow';
$noteTilt = (((int)$note['id'] * 7) % 5) - 2; // inclinación leve y estable: -2° a 2°
$noteDate = date('d/m/Y H:i', strtotime((string)$note['created_at']));
?>
<article class="post-it post-it-<?= $noteColor ?>" data-note-id="<?= (int)$note['id'] ?>" data-color="<?= $noteColor ?>" data-content="<?= htmlspecialchars((string)$note['content'], ENT_QUOTES, 'UTF-8') ?>" style="--tilt:<?= $noteTilt ?>deg">
    <p class="post-it-text"><?= nl2br(htmlspecialchars((string)$note['content'], ENT_QUOTES, 'UTF-8')) ?></p>
    <footer class="post-it-footer">
        <span class="post-it-author" title="<?= htmlspecialchars($noteDate, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string)$note['author_name'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars(date('d/m', strtotime((string)$note['created_at'])), ENT_QUOTES, 'UTF-8') ?></span>
        <?php if ($noteCanEdit): ?><span class="post-it-actions"><button type="button" class="post-it-btn" data-action="edit" title="Editar nota" aria-label="Editar nota">✎</button><button type="button" class="post-it-btn" data-action="delete" title="Eliminar nota" aria-label="Eliminar nota">🗑</button></span><?php endif; ?>
    </footer>
</article>
