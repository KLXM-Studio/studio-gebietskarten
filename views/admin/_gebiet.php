<?php
/**
 * Weitere Angaben eines eigenen Gebiets (Link, Infotext, Bild, Kontakt). Der Editor holt das Formular je Gebiet
 * (GET …/gebiet/{rid}/angaben) und speichert es mit der gemeinsamen Leiste; ohne JavaScript hat es einen eigenen Knopf.
 * Name, Farbe und Flächen stehen bewusst nicht darin – sie gehören der Karte und würden sonst mit altem Stand überschrieben.
 * @var string $adm  @var array $reg
 */
use Core\Fields;
use Klxm\Gebietskarten\AdminController;
$did = (int) $reg['id'];
?>
<section class="adm-card gk-det" id="gk-gebiet" data-gk-det="<?= $did ?>" aria-labelledby="gk-det-h<?= $did ?>">
  <h2 id="gk-det-h<?= $did ?>"><?= e(__('Weitere Angaben zu')) ?> „<span data-gk-det-name><?= e($reg['name']) ?></span>“</h2>
  <p class="gk-det__err" role="alert" data-gk-det-err hidden></p>
  <form method="post" action="<?= e(url($adm . '/gebiet/' . $did . '/angaben')) ?>" data-gk-detform novalidate>
    <?= csrf_field() ?>
    <div class="adm-fields"><?= Fields::renderForm(AdminController::detailFields(), ['link' => $reg['link'], 'text' => $reg['text'], 'media_id' => $reg['media_id'], 'contact' => $reg['contact']], [], 'd' . $did) ?></div>
    <div class="gk-nojs"><button class="adm-btn adm-btn--primary"><?= e(__('Speichern')) ?></button></div>
  </form>
  <form method="post" action="<?= e(url($adm . '/gebiet/' . $did . '/loeschen')) ?>" data-confirm="<?= e(__('Gebiet „{name}“ löschen? Seine Flächen sind danach keinem Gebiet zugeordnet.', ['name' => $reg['name']])) ?>">
    <?= csrf_field() ?><button class="adm-btn adm-btn--small adm-btn--ghost"><?= icon('trash') ?> <?= e(__('Gebiet löschen')) ?></button>
  </form>
</section>
