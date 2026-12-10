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
    $res = $conn->query("SELECT * FROM expenses WHERE id = {$editId} AND status = 'active' AND approval_status = 'pending' LIMIT 1");
    $editRow = $res ? $res->fetch_assoc() : null;
    if (!$editRow) {
        header('Location: ' . app_url('expense/index.php'));
        exit;
    }
}

$userOptions = fetchStaffUsers('active');
$catOptions = getMasterSelectOptions('expense_categories');
$subOptions = getActiveMasterRows('expense_subcategories', 'name ASC');

$pageTitle = $editRow ? 'Edit Expense' : 'Create Expense';
$extraCss = [
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css',
];
$useSidebar = true;
$sidebarActive = 'expenses';

require_once __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-main">
    <div class="page-toolbar">
        <a href="<?php echo app_url('expense/index.php'); ?>" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Expense
        </a>
    </div>

    <div class="form-page-card">
        <div class="form-page-header">
            <div class="master-list-title">
                <div class="master-list-icon" style="background:#0d9488;">
                    <i class="fa-solid fa-receipt"></i>
                </div>
                <div>
                    <h1><?php echo $editRow ? 'Edit Expense' : 'Add Expense'; ?></h1>
                    <p>Record team expense details</p>
                </div>
            </div>
        </div>

        <form method="POST" action="<?php echo app_url('expense/save.php'); ?>" id="expenseForm" class="employee-form" autocomplete="off" enctype="multipart/form-data">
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
                                <option value="<?php echo (int) $u['id']; ?>"<?php echo $editRow && (int)($editRow['user_id'] ?? 0) === (int)$u['id'] ? ' selected' : ''; ?>>
                                    <?php echo htmlspecialchars(trim((string) ($u['full_name'] ?: $u['username']))); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Expense Category <span class="req">*</span></label>
                        <select name="expense_category_id" id="expense_category_id" class="form-control js-select2" required>
                            <option value="">Select Expense Category</option>
                            <?php foreach ($catOptions as $cid => $cname): ?>
                                <option value="<?php echo (int) $cid; ?>"<?php echo $editRow && (int)($editRow['expense_category_id'] ?? 0) === (int)$cid ? ' selected' : ''; ?>><?php echo htmlspecialchars((string) $cname); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Expense SubCategory <span class="req">*</span></label>
                        <select name="expense_subcategory_id" id="expense_subcategory_id" class="form-control js-select2" required>
                            <option value="">Select Expense SubCategory</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Date</label>
                        <input type="text" name="expense_date" class="form-control js-date" placeholder="DD-MM-YYYY"
                               value="<?php echo $editRow && !empty($editRow['expense_date']) ? date('d-m-Y', strtotime($editRow['expense_date'])) : date('d-m-Y'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Request Amount <span class="req">*</span></label>
                        <input type="number" name="amount" class="form-control" step="0.01" min="0.01" required
                               placeholder="Enter Request Amount" value="<?php echo $editRow ? htmlspecialchars($editRow['amount'] ?? '') : ''; ?>">
                    </div>
                    <?php
                    $existingAttachment = $editRow ? trim((string) ($editRow['attachment'] ?? '')) : '';
                    $existingAttName = $existingAttachment !== '' ? basename($existingAttachment) : '';
                    $existingAttExt = $existingAttachment !== '' ? strtolower(pathinfo($existingAttachment, PATHINFO_EXTENSION)) : '';
                    $existingAttIsImg = in_array($existingAttExt, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
                    $existingAttUrl = $existingAttachment !== '' ? app_url($existingAttachment) : '';
                    ?>
                    <div class="form-group">
                        <label id="attachmentLabel">Attachment</label>
                        <input type="hidden" name="remove_attachment" id="expRemoveAttachment" value="0">
                        <div class="custom-file-upload" id="expFileWrap">
                            <input type="file" name="attachment" id="expFileInput" accept="image/*,.pdf" hidden>
                            <button type="button" class="btn-outline-file" id="expFileBtn"><i class="fa-solid fa-cloud-arrow-up"></i> Choose File</button>
                            <span class="file-name-label" id="expFileName"><?php echo $existingAttName !== '' ? htmlspecialchars($existingAttName) : 'No file chosen'; ?></span>
                        </div>
                        <div id="expFilePreview" style="margin-top:8px;<?php echo $existingAttachment !== '' ? '' : 'display:none;'; ?>">
                            <div style="position:relative;display:inline-block;">
                                <img id="expFileThumb"
                                     src="<?php echo $existingAttIsImg ? htmlspecialchars($existingAttUrl) : ''; ?>"
                                     alt="Preview"
                                     style="max-height:80px;border-radius:6px;border:1px solid #e2e8f0;<?php echo ($existingAttachment !== '' && $existingAttIsImg) ? '' : 'display:none;'; ?>">
                                <a id="expFilePdfLink"
                                   href="<?php echo (!$existingAttIsImg && $existingAttUrl !== '') ? htmlspecialchars($existingAttUrl) : '#'; ?>"
                                   target="_blank"
                                   class="btn-secondary btn-sm"
                                   style="<?php echo ($existingAttachment !== '' && !$existingAttIsImg) ? 'display:inline-flex;align-items:center;gap:6px;padding:6px 12px;' : 'display:none;'; ?>">
                                    <i class="fa-solid fa-file-pdf" style="color:#dc2626;"></i> View Attachment
                                </a>
                                <button type="button" id="expFileRemove" style="position:absolute;top:-6px;right:-6px;background:#ef4444;color:#fff;border:none;border-radius:50%;width:20px;height:20px;font-size:11px;line-height:20px;text-align:center;cursor:pointer;">&times;</button>
                            </div>
                        </div>
                    </div>
                    <div class="form-group" style="grid-column:1 / -1;">
                        <label>Remark</label>
                        <textarea name="description" id="expRemark" class="form-control" placeholder="Enter remark" rows="2"><?php echo $editRow ? htmlspecialchars($editRow['description'] ?? '') : ''; ?></textarea>
                    </div>
                </div>
            </div>

            <div class="sticky-actions form-actions">
                <button type="submit" class="btn-primary" id="expenseSubmitBtn">
                    <i class="fa-solid fa-floppy-disk"></i> Save
                </button>
                <a href="<?php echo app_url('expense/index.php'); ?>" class="btn-secondary">Cancel</a>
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
window.EXPENSE_SUBCATEGORIES = <?php echo json_encode(array_map(function($r) {
    return [
        'id' => (int) $r['id'],
        'name' => (string) $r['name'],
        'expense_category_id' => (int) ($r['expense_category_id'] ?? 0),
        'expense_type' => (string) ($r['expense_type'] ?? 'General'),
        'min_amount' => (float) ($r['min_amount'] ?? 0),
        'max_amount' => (float) ($r['max_amount'] ?? 0),
        'per_km_rate' => (float) ($r['per_km_rate'] ?? 0),
        'fix_amount' => (float) ($r['fix_amount'] ?? 0),
        'is_image_required' => (int) ($r['is_image_required'] ?? 0),
    ];
}, $subOptions)); ?>;

document.addEventListener('DOMContentLoaded', function () {
    var remark = document.getElementById('expRemark');
    if (remark) {
        remark.addEventListener('input', function () {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });
    }

    var fileInput = document.getElementById('expFileInput');
    var fileBtn = document.getElementById('expFileBtn');
    var fileName = document.getElementById('expFileName');
    var preview = document.getElementById('expFilePreview');
    var thumb = document.getElementById('expFileThumb');
    var pdfLink = document.getElementById('expFilePdfLink');
    var removeBtn = document.getElementById('expFileRemove');
    var removeFlag = document.getElementById('expRemoveAttachment');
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

    var catSel = document.getElementById('expense_category_id');
    var subSel = document.getElementById('expense_subcategory_id');
    if (!catSel || !subSel) return;

    var editSubId = <?php echo $editRow ? (int)($editRow['expense_subcategory_id'] ?? 0) : 0; ?>;
    function filterSubs() {
        var catId = parseInt(catSel.value) || 0;
        var subs = window.EXPENSE_SUBCATEGORIES || [];
        var html = '<option value="">Select Expense SubCategory</option>';
        subs.forEach(function (s) {
            if (s.expense_category_id === catId) {
                var sel = (s.id === editSubId) ? ' selected' : '';
                html += '<option value="' + s.id + '"' + sel + '>' + s.name + '</option>';
            }
        });
        if (window.jQuery && jQuery.fn.select2 && jQuery(subSel).data('select2')) {
            window.CrmSelect2.destroy(subSel);
        }
        subSel.innerHTML = html;
        if (window.CrmSelect2) {
            window.CrmSelect2.rebind(subSel);
        }
        editSubId = 0;
    }

    if (window.jQuery) {
        jQuery(catSel).on('change select2:select select2:clear', filterSubs);
    } else {
        catSel.addEventListener('change', filterSubs);
    }
    filterSubs();

    // Attachment required indicator
    var attachLabel = document.getElementById('attachmentLabel');
    function updateAttachmentRequired() {
        var sub = getSelectedSub();
        var req = sub && sub.is_image_required === 1;
        if (attachLabel) {
            attachLabel.innerHTML = 'Attachment' + (req ? ' <span class="req">*</span>' : '');
        }
    }
    if (window.jQuery) {
        jQuery(subSel).on('change select2:select select2:clear', updateAttachmentRequired);
    } else {
        subSel.addEventListener('change', updateAttachmentRequired);
    }
    updateAttachmentRequired();

    // Amount validation based on subcategory limits
    var amountInput = document.querySelector('input[name="amount"]');

    function getSelectedSub() {
        var subId = parseInt(subSel.value) || 0;
        var subs = window.EXPENSE_SUBCATEGORIES || [];
        for (var i = 0; i < subs.length; i++) {
            if (subs[i].id === subId) return subs[i];
        }
        return null;
    }

    function validateAmount() {
        var sub = getSelectedSub();
        var amt = parseFloat(amountInput.value) || 0;
        if (!sub || amt <= 0) return true;
        if (sub.expense_type === 'General') {
            if (sub.min_amount > 0 && amt < sub.min_amount) {
                toastr.error('Amount must be at least ₹' + sub.min_amount.toFixed(2) + ' for this subcategory.');
                return false;
            }
            if (sub.max_amount > 0 && amt > sub.max_amount) {
                toastr.error('Amount cannot exceed ₹' + sub.max_amount.toFixed(2) + ' for this subcategory.');
                return false;
            }
        } else if (sub.expense_type === 'Food' && sub.fix_amount > 0 && amt > sub.fix_amount) {
            toastr.error('Amount cannot exceed fixed amount ₹' + sub.fix_amount.toFixed(2));
            return false;
        }
        return true;
    }

    // AJAX form submit
    var form = document.getElementById('expenseForm');
    var submitBtn = document.getElementById('expenseSubmitBtn');
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var sub = getSelectedSub();
        if (sub && sub.is_image_required === 1) {
            var hasFile = fileInput && fileInput.files && fileInput.files.length > 0;
            var hasExisting = removeFlag && removeFlag.value !== '1' && document.getElementById('expFilePreview') && document.getElementById('expFilePreview').style.display !== 'none';
            if (!hasFile && !hasExisting) {
                toastr.error('Attachment is required for this subcategory.');
                return;
            }
        }
        if (!validateAmount()) return;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';
        var fd = new FormData(form);
        fetch(form.action, { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res.ok) {
                    toastr.success(res.message || 'Expense added successfully.');
                    setTimeout(function () { window.location.href = res.redirect || '<?php echo app_url('expense/index.php'); ?>'; }, 800);
                } else {
                    toastr.error(res.message || 'Failed to save.');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Save';
                }
            })
            .catch(function () {
                toastr.error('Network error.');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Save';
            });
    });
});
</script>
<?php
$extraJs = [
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js',
];
require_once __DIR__ . '/../includes/footer.php';
