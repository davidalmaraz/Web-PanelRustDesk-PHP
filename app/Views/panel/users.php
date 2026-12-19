<?php $this->extend('layouts/app'); ?>

<?php $this->section('content'); ?>
<div id="users-root" class="page">
    <div class="page-header">
        <div>
            <h1 class="page-title"><?= esc(lang('Panel.usr_title')) ?></h1>
            <p class="page-subtitle"><?= esc(lang('Panel.usr_subtitle')) ?></p>
        </div>
        <div class="page-actions">
            <button type="button" class="btn btn-primary" id="user-new">
                <svg class="icon" aria-hidden="true"><use href="#i-plus"></use></svg>
                <span><?= esc(lang('Panel.usr_new')) ?></span>
            </button>
        </div>
    </div>

    <section class="card" aria-labelledby="users-table-title">
        <h2 class="sr-only" id="users-table-title"><?= esc(lang('Panel.usr_list_title')) ?></h2>
        <div class="table-wrap" id="users-table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col"><?= esc(lang('Panel.common_username')) ?></th>
                        <th scope="col"><?= esc(lang('Panel.common_name')) ?></th>
                        <th scope="col"><?= esc(lang('Panel.common_email_col')) ?></th>
                        <th scope="col"><?= esc(lang('Panel.usr_col_role')) ?></th>
                        <th scope="col"><?= esc(lang('Panel.common_status')) ?></th>
                        <th scope="col"><?= esc(lang('Panel.usr_last_access')) ?></th>
                        <th scope="col"><span class="sr-only"><?= esc(lang('Panel.common_actions')) ?></span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <tr class="skeleton-row" aria-hidden="true">
                            <td><span class="skeleton skeleton-text"></span><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                            <td><span class="skeleton skeleton-text"></span></td>
                            <td><span class="skeleton skeleton-text"></span></td>
                            <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                            <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                            <td><span class="skeleton skeleton-text"></span></td>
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
