<?php
require_once __DIR__.'/../includes/member.php';
$user=require_login();
if($user['role']==='admin')redirect('admin/dashboard.php');
expire_pickup_reservations((int)$user['id']);
expire_unpaid_delivery_requests((int)$user['id']);
activate_estimated_deliveries((int)$user['id']);
refresh_overdue_borrowings((int)$user['id']);
$borrowings=rows('SELECT b.*,k.title,k.book_id FROM borrowings b JOIN books k ON k.id=b.book_id WHERE b.user_id=? AND b.history_visible=1 ORDER BY b.created_at DESC',[$user['id']]);
$complaints=rows('SELECT c.*,k.title,k.book_id FROM complaints c JOIN books k ON k.id=c.book_id WHERE c.user_id=? ORDER BY c.created_at DESC',[$user['id']]);
$reviews=rows('SELECT r.*,k.title,k.book_id FROM reviews r JOIN books k ON k.id=r.book_id WHERE r.user_id=? ORDER BY r.created_at DESC',[$user['id']]);
$extensions=rows('SELECT e.*,k.title FROM extensions e JOIN borrowings br ON br.id=e.borrowing_id JOIN books k ON k.id=br.book_id WHERE e.user_id=? ORDER BY e.requested_at DESC',[$user['id']]);
$attendances=rows('SELECT check_in,check_out,duration FROM attendances WHERE user_id=? ORDER BY check_in DESC',[$user['id']]);
member_start('Riwayat Anggota',$user,'Riwayat.php');
?>
<section class="member-section">
    <span class="member-kicker">AKTIVITAS ANGGOTA</span>
    <h1>Riwayat</h1>
    <h2>Peminjaman buku</h2>
    <div class="member-table-wrap">
        <table>
            <thead><tr><th>Buku</th><th>Mulai pinjam</th><th>Batas pengembalian / proses</th><th>Dikembalikan</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach($borrowings as $borrowing): ?>
                    <tr>
                        <td data-label="Buku"><?=e($borrowing['title'])?> <small>(<?=e($borrowing['book_id'])?>)</small><?php if($borrowing['status']==='cancelled'&&!empty($borrowing['admin_note'])):?><br><small class="member-admin-note">Catatan admin: <?=e($borrowing['admin_note'])?></small><?php endif;?></td>
                        <td data-label="Mulai pinjam"><?php if($borrowing['status']==='courier_pending'):?>Menunggu admin menyerahkan paket<?php elseif($borrowing['status']==='in_transit'):?>Dalam perjalanan bersama kurir<?php elseif($borrowing['status']==='pickup_pending'):?>Menunggu konfirmasi admin<?php elseif($borrowing['status']==='awaiting_payment'):?>Menunggu pembayaran<?php elseif(in_array($borrowing['status'],['active','overdue','returned'],true)):?><?=date_id($borrowing['borrowed_at'],true)?><?php else:?>—<?php endif;?></td>
                        <td data-label="Batas pengembalian / proses"><?php if($borrowing['status']==='pickup_pending'):?>Ambil sebelum <?=date_id($borrowing['pickup_deadline'],true)?><?php elseif($borrowing['status']==='awaiting_payment'):?>Bayar sebelum <?=date_id($borrowing['payment_deadline'],true)?><?php elseif(in_array($borrowing['status'],['courier_pending','in_transit'],true)):?>Estimasi sampai <?=date_id($borrowing['estimated_delivery'],true)?><?php elseif(in_array($borrowing['status'],['active','overdue','returned'],true)):?><?=date_id($borrowing['due_date'],true)?><?php else:?>—<?php endif;?></td>
                        <td data-label="Dikembalikan"><?=date_id($borrowing['returned_at'],true)?></td>
                        <td data-label="Status"><?=member_borrowing_badge($borrowing['status'])?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if(!$borrowings): ?><tr><td colspan="5">Belum ada riwayat peminjaman.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<section class="member-section">
    <h2>Aduan terkirim</h2>
    <?php foreach($complaints as $complaint): ?>
        <article class="history-item"><b><?=e($complaint['title'])?> · <?=e(ucfirst($complaint['type']))?></b><p><?=e($complaint['description'])?></p><small><?=date_id($complaint['created_at'],true)?> · Status: <?=e($complaint['status'])?><?= $complaint['admin_note']?' · Respon admin: '.e($complaint['admin_note']):' · Menunggu admin merespon'?></small></article>
    <?php endforeach; ?>
    <?php if(!$complaints): ?><p>Belum ada aduan.</p><?php endif; ?>
</section>
<section class="member-section">
    <h2>Ajuan perpanjangan</h2>
    <?php foreach($extensions as $extension): ?>
        <article class="history-item"><b><?=e($extension['title'])?> · <?= (int)$extension['duration_days'] ?> hari</b><p><?=e($extension['reason']??'')?></p><small><?=date_id($extension['requested_at'],true)?> · <?=e($extension['status'])?><?= $extension['admin_note']?' · Catatan admin: '.e($extension['admin_note']):''?></small></article>
    <?php endforeach; ?>
    <?php if(!$extensions): ?><p>Belum ada ajuan perpanjangan.</p><?php endif; ?>
</section>
<section class="member-section">
    <h2>Review terkirim</h2>
    <?php foreach($reviews as $review): ?>
        <article class="history-item"><b><?=e($review['title'])?> · <?=str_repeat('★',(int)$review['rating'])?></b><p><?=e($review['review'])?></p><small><?=date_id($review['created_at'],true)?></small></article>
    <?php endforeach; ?>
    <?php if(!$reviews): ?><p>Belum ada review.</p><?php endif; ?>
</section>
<section class="member-section">
    <h2>Riwayat kedatangan perpustakaan</h2>
    <div class="member-table-wrap">
        <table>
            <thead><tr><th>Waktu datang</th><th>Waktu pulang</th><th>Durasi</th></tr></thead>
            <tbody>
                <?php foreach($attendances as $visit): ?>
                    <tr>
                        <td data-label="Waktu datang"><?=date_id($visit['check_in'],true)?></td>
                        <td data-label="Waktu pulang"><?=date_id($visit['check_out'],true)?></td>
                        <td data-label="Durasi"><?=$visit['duration']===null?'Masih di perpustakaan':e(format_attendance_duration((int)$visit['duration']))?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if(!$attendances): ?><tr><td colspan="3">Belum ada riwayat kedatangan.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php member_end(); ?>
