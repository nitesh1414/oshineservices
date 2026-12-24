<?php
/**
 * Organization shortcuts. Variables: $organizations, $notice
 */
?>
<header class="dashboard-heading">
    <div>
        <h1>Dashboard</h1>
        <p>Choose an organization to create an invoice or quotation.</p>
    </div>
    <time datetime="<?= date('Y-m-d') ?>">
        <svg class="dash-icon" viewBox="0 0 24 24" aria-hidden="true">
            <rect x="3" y="5" width="18" height="16" rx="3"/>
            <path d="M7.5 3v4m9-4v4M3 10h18"/>
        </svg>
        <span><?= date('l, j F Y') ?></span>
    </time>
</header>

<?php if (!empty($notice)): ?>
    <div class="alert alert-warning" role="alert"><?= e($notice) ?></div>
<?php endif; ?>

<div class="organization-grid">
    <?php foreach ($organizations as $id => $org): ?>
        <section class="org-card" aria-labelledby="org-<?= (int) $id ?>" style="--card-accent: <?= e($org['theme']['accent']) ?>">
            <div class="org-cover" aria-hidden="true"></div>
            <?php if (!empty($org['logo'])): ?>
                <div class="org-mark"><img src="<?= e($org['logo']) ?>" alt=""></div>
            <?php endif; ?>

            <h2 id="org-<?= (int) $id ?>"><?= e($org['name']) ?></h2>
            <dl class="org-details">
                <div>
                    <dt>GSTIN</dt>
                    <dd><?= e($org['gstin']) ?></dd>
                </div>
                <?php if ((string) $org['vendor_code'] !== ''): ?>
                    <div>
                        <dt>BPCL vendor code</dt>
                        <dd><?= e($org['vendor_code']) ?></dd>
                    </div>
                <?php endif; ?>
            </dl>

            <div class="org-actions">
                <a href="create_invoice.php?id=<?= (int) $id ?>">
                    <svg class="dash-icon" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M5 21V3l3.5 2L12 3l3.5 2L19 3v18l-3.5-2-3.5 2-3.5-2Z M9 10h6m-6 4h4"/>
                    </svg>
                    New invoice<span class="visually-hidden"> for <?= e($org['name']) ?></span>
                </a>
                <a href="create_quote.php?id=<?= (int) $id ?>">
                    <svg class="dash-icon" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v2M7 8h6m-6 4h3M20.5 10.5a2.12 2.12 0 0 1 0 3L14 20l-4 1 1-4 6.5-6.5a2.12 2.12 0 0 1 3 0ZM16.5 11.5l3 3"/>
                    </svg>
                    New quotation<span class="visually-hidden"> for <?= e($org['name']) ?></span>
                </a>
            </div>
        </section>
    <?php endforeach; ?>
</div>

<p class="dashboard-note">
    <svg class="dash-icon" viewBox="0 0 24 24" aria-hidden="true">
        <path d="M12 2 4 5v6c0 5 3 8 8 11 5-3 8-6 8-11V5ZM8.5 12l2.5 2.5 4.5-5"/>
    </svg>
    PDFs download to your device. We don’t store them, so keep a record of issued numbers.
</p>
