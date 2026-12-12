<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/master_helper.php';
require_once __DIR__ . '/../includes/expense_leave_helper.php';

requireLogin();
ensureExpenseLeaveTables();

$editId = (int) ($_GET['id'] ?? 0);
$editRow = null;
if ($editId > 0) {
    $conn = getDBConnection();
    $pendingCond = isAdmin() ? '' : " AND approval_status = 'pending'";
    $res = $conn->query("SELECT * FROM leave_applications WHERE id = {$editId} AND status = 'active'{$pendingCond} LIMIT 1");
    $editRow = $res ? $res->fetch_assoc() : null;
    if (!$editRow) {
        header('Location: ' . app_url('leave/index.php'));
        exit;
    }
}

$userOptions = fetchStaffUsers('active');
$leaveTypeOptions = getMasterSelectOptions('leave_types');

$pageTitle = $editRow ? 'Edit Leave Application' : 'Add Leave Application';
$extraCss = [
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css',
];
$useSidebar = true;
$sidebarActive = 'leave_applications';

require_once __DIR__ . '/../includes/header.php';

$selDayType = $editRow ? strtolower((string) ($editRow['leave_day_type'] ?? 'full_day')) : 'full_day';
$selStatus = $editRow ? strtolower((string) ($editRow['approval_status'] ?? 'pending')) : 'pending';
$existingAttachment = $editRow ? trim((string) ($editRow['attachment'] ?? '')) : '';
$existingAttName = $existingAttachment !== '' ? basename($existingAttachment) : '';
$existingAttExt = $existingAttachment !== '' ? strtolower(pathinfo($existingAttachment, PATHINFO_EXTENSION)) : '';
$existingAttIsImg = in_array($existingAttExt, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
$existingAttUrl = $existingAttachment !== '' ? app_url($existingAttachment) : '';
?>
<main class="dashboard-main">
    <div class="page-toolbar">
        <a href="<?php echo app_url('leave/index.php'); ?>" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Leave Application
        </a>
    </div>

    <div class="form-page-card">
        <div class="form-page-header">
            <div class="master-list-title">
                <div class="master-list-icon" style="background:#7c3aed;">
                    <i class="fa-solid fa-calendar-check"></i>
                </div>
                <div>
                    <h1><?php echo $editRow ? 'Edit Leave Application' : 'Add Leave Application'; ?></h1>
                    <p>Record team leave application details</p>
                </div>
            </div>
        </div>

        <form method="POST" action="<?php echo app_url('leave/save.php'); ?>" id="leaveForm" class="employee-form" autocomplete="off" enctype="multipart/form-data">
            <input type="hidden" name="ajax" value="1">
            <?php if ($editRow): ?>
                <input type="hidden" name="id" value="<?php echo $editId; ?>">
            <?php endif; ?>

            <div class="form-section">
                <div class="form-grid form-grid-3">
                    <div class="form-group">
                        <label>Team Person <span class="req">*</span></label>
                        <select name="user_id" class="form-control js-select2" required>
                            <option value="">Select Team Person</option>
                            <?php foreach ($userOptions as $u): ?>
                                <option value="<?php echo (int) $u['id']; ?>"<?php echo $editRow && (int) ($editRow['user_id'] ?? 0) === (int) $u['id'] ? ' selected' : ''; ?>>
                                    <?php echo htmlspecialchars(trim((string) ($u['full_name'] ?: $u['username']))); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Leave Type <span class="req">*</span></label>
                        <select name="leave_type_id" class="form-control js-select2" required>
                            <option value="">Select Leave Type</option>
                            <?php foreach ($leaveTypeOptions as $ltId => $ltName): ?>
                                <option value="<?php echo (int) $ltId; ?>"<?php echo $editRow && (int) ($editRow['leave_type_id'] ?? 0) === (int) $ltId ? ' selected' : ''; ?>>
                                    <?php echo htmlspecialchars((string) $ltName); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Day Type <span class="req">*</span></label>
                        <select name="leave_day_type" id="leaveDayType" class="form-control js-select2" required>
                            <option value="full_day"<?php echo $selDayType === 'full_day' ? ' selected' : ''; ?>>Full Day</option>
                            <option value="half_day"<?php echo $selDayType === 'half_day' ? ' selected' : ''; ?>>Half Day</option>
                        </select>
                    </div>
                    <?php
                    $isHalfDay = ($selDayType === 'half_day');
                    $fromDtVal = '';
                    $toDtVal = '';
                    if ($editRow && !empty($editRow['from_date'])) {
                        $fromDtVal = date('d-m-Y', strtotime($editRow['from_date']));
                        if ($isHalfDay && !empty($editRow['from_time'])) {
                            $fromDtVal .= ' ' . date('h:i A', strtotime($editRow['from_time']));
                        }
                    }
                    if ($editRow && !empty($editRow['to_date'])) {
                        $toDtVal = date('d-m-Y', strtotime($editRow['to_date']));
                        if ($isHalfDay && !empty($editRow['to_time'])) {
                            $toDtVal .= ' ' . date('h:i A', strtotime($editRow['to_time']));
                        }
                    }
                    $dtPickerClass = $isHalfDay ? 'js-datetime' : 'js-date';
                    $dtPlaceholder = $isHalfDay ? 'DD-MM-YYYY HH:MM AM/PM' : 'DD-MM-YYYY';
                    ?>
                    <div class="form-group">
                        <label id="leaveFromLabel"><?php echo $isHalfDay ? 'From Date &amp; Time' : 'From Date'; ?> <span class="req">*</span></label>
                        <input type="text" name="from_datetime" id="leaveFromDateTime" class="form-control <?php echo $dtPickerClass; ?>" placeholder="<?php echo $dtPlaceholder; ?>" required
                               value="<?php echo htmlspecialchars($fromDtVal); ?>">
                    </div>
                    <div class="form-group">
                        <label id="leaveToLabel"><?php echo $isHalfDay ? 'To Date &amp; Time' : 'To Date'; ?> <span class="req">*</span></label>
                        <input type="text" name="to_datetime" id="leaveToDateTime" class="form-control <?php echo $dtPickerClass; ?>" placeholder="<?php echo $dtPlaceholder; ?>" required
                               value="<?php echo htmlspecialchars($toDtVal); ?>">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="approval_status" class="form-control js-select2">
                            <option value="pending"<?php echo $selStatus === 'pending' ? ' selected' : ''; ?>>Pending</option>
                            <option value="approved"<?php echo $selStatus === 'approved' ? ' selected' : ''; ?>>Approved</option>
                            <option value="rejected"<?php echo $selStatus === 'rejected' ? ' selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Attachment</label>
                        <input type="hidden" name="remove_attachment" id="leaveRemoveAttachment" value="0">
                        <div class="custom-file-upload" id="leaveFileWrap">
                            <input type="file" name="attachment" id="leaveFileInput" accept="image/*,.pdf" hidden>
                            <button type="button" class="btn-outline-file" id="leaveFileBtn"><i class="fa-solid fa-cloud-arrow-up"></i> Choose File</button>
                            <span class="file-name-label" id="leaveFileName"><?php echo $existingAttName !== '' ? htmlspecialchars($existingAttName) : 'No file chosen'; ?></span>
                        </div>
                        <div id="leaveFilePreview" style="margin-top:8px;<?php echo $existingAttachment !== '' ? '' : 'display:none;'; ?>">
                            <div style="position:relative;display:inline-block;">
                                <img id="leaveFileThumb"
                                     src="<?php echo $existingAttIsImg ? htmlspecialchars($existingAttUrl) : ''; ?>"
                                     alt="Preview"
                                     style="max-height:80px;border-radius:6px;border:1px solid #e2e8f0;<?php echo ($existingAttachment !== '' && $existingAttIsImg) ? '' : 'display:none;'; ?>">
                                <a id="leaveFilePdfLink"
                                   href="<?php echo (!$existingAttIsImg && $existingAttUrl !== '') ? htmlspecialchars($existingAttUrl) : '#'; ?>"
                                   target="_blank"
                                   class="btn-secondary btn-sm"
                                   style="<?php echo ($existingAttachment !== '' && !$existingAttIsImg) ? 'display:inline-flex;align-items:center;gap:6px;padding:6px 12px;' : 'display:none;'; ?>">
                                    <i class="fa-solid fa-file-pdf" style="color:#dc2626;"></i> View Attachment
                                </a>
                                <button type="button" id="leaveFileRemove" style="position:absolute;top:-6px;right:-6px;background:#ef4444;color:#fff;border:none;border-radius:50%;width:20px;height:20px;font-size:11px;line-height:20px;text-align:center;cursor:pointer;">&times;</button>
                            </div>
                        </div>
                    </div>
                    <div class="form-group" style="grid-column:1 / -1;">
                        <label>Leave Reason</label>
                        <textarea name="reason" id="leaveReason" class="form-control" placeholder="Enter leave reason" rows="2" style="resize:none;overflow:hidden;"><?php echo $editRow ? htmlspecialchars((string) ($editRow['reason'] ?? '')) : ''; ?></textarea>
                    </div>
                </div>
            </div>

            <div class="sticky-actions form-actions">
                <button type="submit" class="btn-primary" id="leaveSubmitBtn">
                    <i class="fa-solid fa-floppy-disk"></i> Save
                </button>
                <a href="<?php echo app_url('leave/index.php'); ?>" class="btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</main>
<style>
.custom-file-upload{display:flex;align-items:center;gap:10px;padding:6px 0;}
.btn-outline-file{background:#fff;border:1.5px dashed #d1a054;color:#b45309;border-radius:6px;padding:7px 16px;font-size:13px;font-weight:600;cursor:pointer;transition:all .2s;}
.btn-outline-file:hover{background:#fef3c7;border-color:#b45309;}
.btn-outline-file i{margin-right:4px;}
.file-name-label{color:#64748b;font-size:13px;}
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var reason = document.getElementById('leaveReason');
    function autoSizeReason() {
        if (!reason) return;
        reason.style.height = 'auto';
        reason.style.height = reason.scrollHeight + 'px';
    }
    if (reason) {
        reason.addEventListener('input', autoSizeReason);
        autoSizeReason();
    }

    var fileInput = document.getElementById('leaveFileInput');
    var fileBtn = document.getElementById('leaveFileBtn');
    var fileName = document.getElementById('leaveFileName');
    var preview = document.getElementById('leaveFilePreview');
    var thumb = document.getElementById('leaveFileThumb');
    var pdfLink = document.getElementById('leaveFilePdfLink');
    var removeBtn = document.getElementById('leaveFileRemove');
    var removeFlag = document.getElementById('leaveRemoveAttachment');
    if (fileBtn && fileInput) {
        fileBtn.addEventListener('click', function () { fileInput.click(); });
        fileInput.addEventListener('change', function () {
            var f = this.files[0];
            if (f) {
                if (removeFlag) removeFlag.value = '0';
                fileName.textContent = f.name;
                if (f.type.startsWith('image/')) {
                    var reader = new FileReader();
                    reader.onload = function (e) {
                        thumb.src = e.target.result;
                        thumb.style.display = '';
                        if (pdfLink) pdfLink.style.display = 'none';
                        preview.style.display = '';
                    };
                    reader.readAsDataURL(f);
                } else {
                    thumb.style.display = 'none';
                    if (pdfLink) pdfLink.style.display = 'none';
                    preview.style.display = 'none';
                }
            } else {
                fileName.textContent = 'No file chosen';
                preview.style.display = 'none';
            }
        });
        removeBtn.addEventListener('click', function () {
            fileInput.value = '';
            if (removeFlag) removeFlag.value = '1';
            fileName.textContent = 'No file chosen';
            thumb.src = '';
            thumb.style.display = 'none';
            if (pdfLink) pdfLink.style.display = 'none';
            preview.style.display = 'none';
        });
    }

    var dayTypeSel = document.getElementById('leaveDayType');
    var fromInput = document.getElementById('leaveFromDateTime');
    var toInput = document.getElementById('leaveToDateTime');
    var fromLabel = document.getElementById('leaveFromLabel');
    var toLabel = document.getElementById('leaveToLabel');

    function syncDayTypePickers() {
        var isHalf = dayTypeSel && dayTypeSel.value === 'half_day';
        if (fromLabel) fromLabel.innerHTML = (isHalf ? 'From Date &amp; Time' : 'From Date') + ' <span class="req">*</span>';
        if (toLabel) toLabel.innerHTML = (isHalf ? 'To Date &amp; Time' : 'To Date') + ' <span class="req">*</span>';
        if (window.CrmCloseClockDtp) window.CrmCloseClockDtp();

        [fromInput, toInput].forEach(function (inp) {
            if (!inp) return;
            var cur = String(inp.value || '').trim();
            if (isHalf) {
                if (inp._flatpickr) {
                    inp._flatpickr.destroy();
                }
                inp.classList.remove('js-date');
                inp.classList.add('js-datetime');
                inp.setAttribute('placeholder', 'DD-MM-YYYY HH:MM AM/PM');
            } else {
                // Keep only DD-MM-YYYY when switching to Full Day
                var m = cur.match(/^(\d{2}-\d{2}-\d{4})/);
                inp.value = m ? m[1] : '';
                inp.classList.remove('js-datetime');
                inp.classList.add('js-date');
                inp.setAttribute('placeholder', 'DD-MM-YYYY');
            }
            if (window.CrmInitDates) {
                window.CrmInitDates(inp.parentNode);
            }
        });
    }
    if (dayTypeSel) {
        if (window.jQuery) {
            jQuery(dayTypeSel).on('change select2:select', syncDayTypePickers);
        } else {
            dayTypeSel.addEventListener('change', syncDayTypePickers);
        }
    }

    var form = document.getElementById('leaveForm');
    var submitBtn = document.getElementById('leaveSubmitBtn');
    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';
            var fd = new FormData(form);
            fetch(form.action, { method: 'POST', body: fd })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (res.ok) {
                        if (window.toastr) toastr.success(res.message || 'Leave application saved.');
                        setTimeout(function () {
                            window.location.href = res.redirect || '<?php echo app_url('leave/index.php'); ?>';
                        }, 800);
                    } else {
                        if (window.toastr) toastr.error(res.message || 'Failed to save.');
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Save';
                    }
                })
                .catch(function () {
                    if (window.toastr) toastr.error('Network error.');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Save';
                });
        });
    }
});
</script>
<?php
$extraJs = [
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js',
];
require_once __DIR__ . '/../includes/footer.php';

