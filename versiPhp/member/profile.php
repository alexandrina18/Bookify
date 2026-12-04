<?php
require_once __DIR__.'/../includes/member.php';$user=require_login();if($user['role']==='admin')redirect('admin/dashboard.php');
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(($_POST['form_action']??'')==='profile'){
        $name=trim($_POST['name']??'');$email=trim($_POST['email']??'');$phone=trim($_POST['phone']??'');$address=trim($_POST['address']??'');$gender=$_POST['gender']??'';$nik=trim($_POST['nik']??'');
        $duplicate=one('SELECT id FROM users WHERE email=? AND id<>?',[$email,$user['id']]);
        $photoPath=$user['photo_path']??null;
        $uploadError=$_FILES['photo']['error']??UPLOAD_ERR_NO_FILE;
        $profileValid=!($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||$duplicate||!in_array($gender,['male','female'],true));
        if(!$profileValid){
            flash('Periksa kembali nama, email, dan gender. Email tidak boleh dipakai anggota lain.','error');
        }elseif($uploadError!==UPLOAD_ERR_NO_FILE){
            $imageInfo=$uploadError===UPLOAD_ERR_OK&&is_uploaded_file($_FILES['photo']['tmp_name'])&&$_FILES['photo']['size']<=2000000?getimagesize($_FILES['photo']['tmp_name']):false;
            $extensions=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp'];
            if(!$imageInfo||!isset($extensions[$imageInfo[2]])){
                $profileValid=false;
                flash('Foto profil harus berupa JPG, PNG, atau WebP dengan ukuran maksimal 2 MB.','error');
            }else{
                $directory=__DIR__.'/../uploads/profiles';
                if(!is_dir($directory)&&!mkdir($directory,0775,true)&&!is_dir($directory)){throw new RuntimeException('Folder foto profil tidak dapat dibuat.');}
                $fileName=bin2hex(random_bytes(16)).'.'.$extensions[$imageInfo[2]];
                if(!move_uploaded_file($_FILES['photo']['tmp_name'],$directory.'/'.$fileName)){throw new RuntimeException('Foto profil gagal disimpan.');}
                $photoPath='uploads/profiles/'.$fileName;
            }
        }
        if($profileValid){
            execute('UPDATE users SET name=?,email=?,phone=?,address=?,gender=?,nik=?,photo_path=?,updated_at=CURRENT_TIMESTAMP WHERE id=?',[$name,$email,$phone,$address,$gender,$nik,$photoPath,$user['id']]);
            foreach(['name'=>$name,'email'=>$email,'phone'=>$phone,'address'=>$address,'gender'=>$gender,'nik'=>$nik,'photo_path'=>$photoPath] as $key=>$value)$_SESSION['user'][$key]=$value;
            flash('Profil berhasil diperbarui.');
        }
        redirect('member/profile.php');
    }
    if(($_POST['form_action']??'')==='password'){$record=one('SELECT password FROM users WHERE id=?',[$user['id']]);$new=$_POST['new_password']??'';if(!password_verify($_POST['current_password']??'',$record['password']))flash('Kata sandi saat ini tidak sesuai.','error');elseif(strlen($new)<8||$new!==($_POST['confirm_password']??''))flash('Kata sandi baru minimal 8 karakter dan konfirmasi harus sama.','error');else{execute('UPDATE users SET password=?,updated_at=CURRENT_TIMESTAMP WHERE id=?',[password_hash($new,PASSWORD_DEFAULT),$user['id']]);flash('Kata sandi berhasil diganti.');}redirect('member/profile.php');}
}
$profile=one('SELECT * FROM users WHERE id=?',[$user['id']]);member_start('Profil Siswa',$user,''); ?>
<section class="member-section">
    <span class="member-kicker">DATA SISWA SMA GLITZ</span>
    <h1>Profil Siswa</h1>
    <div class="profile-card">
        <span class="profile-avatar profile-photo">
            <?php if(!empty($profile['photo_path'])): ?>
                <img src="<?=e(url($profile['photo_path']))?>" alt="Foto <?=e($profile['name'])?>">
            <?php else: ?>
                <img src="<?=e(url('assets/profile-default.svg'))?>" alt="Foto profil <?=e($profile['name'])?>">
            <?php endif; ?>
        </span>
        <div class="profile-fields">
            <p><small>Nama Lengkap</small><b><?=e($profile['name'])?></b></p>
            <p><small>NIM</small><b><?=e($profile['nis']?:$profile['member_id'])?></b></p>
            <p><small>Kelas / Jurusan</small><b><?=e($profile['kelas']?:'SMA GLITZ')?></b></p>
            <p><small>Email Siswa</small><b><?=e($profile['email'])?></b></p>
            <p><small>Alamat Lengkap</small><b><?=e($profile['address']?:'Belum diisi')?></b></p>
            <p><small>Jenis Kelamin</small><b><?=e(($profile['gender']??'')==='male'?'Laki-laki':(($profile['gender']??'')==='female'?'Perempuan':'Belum diisi'))?></b></p>
            <p><small>No. Telepon / WA</small><b><?=e($profile['phone']?:'Belum diisi')?></b></p>
        </div>
        <?php $barcodeId=(string)($profile['nis']?:$profile['member_id']); ?>
        <div class="member-barcode profile-barcode">
            <?php if($barcodeId==='20241001'): ?>
                <img class="member-barcode-image" src="<?=e(url('assets/barcode.jpg'))?>" alt="Barcode NIM 20241001">
            <?php else: ?>
                <span>Barcode belum tersedia</span>
            <?php endif; ?>
            <small><?=e($barcodeId)?></small>
        </div>
    </div>
    <div class="profile-actions">
        <details class="profile-editor">
            <summary class="member-see-all">Edit profil</summary>
            <form class="member-form visible" method="post" enctype="multipart/form-data">
                <input type="hidden" name="form_action" value="profile">
                <label>Foto Profil<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG, atau WebP maksimal 2 MB.</small></label>
                <label>Nama Lengkap<input name="name" value="<?=e($profile['name'])?>" required></label>
                <label>Email<input type="email" name="email" value="<?=e($profile['email'])?>" required></label>
                <label>No. Telepon / WA<input type="tel" name="phone" value="<?=e($profile['phone']??'')?>" maxlength="32"></label>
                <label>Alamat Tinggal<textarea name="address" rows="3"><?=e($profile['address']??'')?></textarea></label>
                <label>Jenis Kelamin<select name="gender"><option value="female" <?=($profile['gender']==='female'?'selected':'')?>>Perempuan</option><option value="male" <?=($profile['gender']==='male'?'selected':'')?>>Laki-laki</option></select></label>
                <label>Nomor KTP / NIK<input name="nik" value="<?=e($profile['nik']??'')?>" maxlength="32"></label>
                <button type="submit" class="btn btn-primary">Simpan Profil</button>
            </form>
        </details>
        <details class="profile-editor">
            <summary class="member-see-all">Ganti password</summary>
            <form class="member-form visible" method="post">
                <input type="hidden" name="form_action" value="password">
                <label>Password saat ini<input type="password" name="current_password" required></label>
                <label>Password baru<input type="password" name="new_password" minlength="8" required></label>
                <label>Konfirmasi password baru<input type="password" name="confirm_password" minlength="8" required></label>
                <button type="submit">Simpan password</button>
            </form>
        </details>
    </div>
</section>
<?php member_end(); ?>
