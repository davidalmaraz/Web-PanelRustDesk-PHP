<?php $this->extend('layouts/app'); ?>

<?php $this->section('content'); ?>
<div id="groups-root" class="page">
    <div class="page-header">
        <div>
            <h1 class="page-title"><?= esc(lang('Panel.grp_title')) ?></h1>
            <p class="page-subtitle"><?= esc(lang('Panel.grp_subtitle')) ?></p>
        </div>
        <div class="page-actions">
            <button type="button" class="btn btn-primary" id="groups-new">
                <svg class="icon" aria-hidden="true"><use href="#i-plus"></use></svg>
                <span><?= esc(lang('Panel.grp_new')) ?></span>
            </button>
        </div>
    </div>

    <section class="card" aria-labelledby="groups-table-title">
        <h2 class="sr-only" id="groups-table-title"><?= esc(lang('Panel.grp_list_title')) ?></h2>
        <div class="table-wrap" id="groups-table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col"><?= esc(lang('Panel.common_group')) ?></th>
                        <th scope="col"><?= esc(lang('Panel.common_devices')) ?></th>
                        <th scope="col"><?= esc(lang('Panel.grp_shared_with')) ?></th>
                        <th scope="col"><span class="sr-only"><?= esc(lang('Panel.common_actions')) ?></span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <tr class="skeleton-row" aria-hidden="true">
                            <td><span class="skeleton skeleton-text"></span><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                            <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                            <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                            <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                        </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php $this->endSection(); ?>

<?php $this->section('scripts'); ?>
<?php $this->endSection(); ?>
