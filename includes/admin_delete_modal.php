<?php
/**
 * SmartApply – Shared Admin Delete Confirmation Modal Partial
 */

declare(strict_types=1);
?>
<!-- Delete Confirmation Modal -->
<div class="modal-backdrop" id="deleteModal" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 id="deleteModalTitle">Confirm Record Deletion</h3>
            <button type="button" class="modal-close js-close-modal" aria-label="Close modal">&times;</button>
        </div>

        <form action="<?= e(url_path('admin/delete_student.php')) ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="student_id" id="deleteStudentId" value="">

            <div class="modal-body">
                <div class="alert alert-warning mb-16">
                    <span>This action permanently deletes the student registration record and cannot be undone.</span>
                </div>
                <p class="mb-0">
                    Are you sure you want to delete application
                    <strong id="deleteStudentAppId"></strong> for
                    <strong id="deleteStudentName"></strong>?
                </p>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline js-close-modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Yes, Delete Record</button>
            </div>
        </form>
    </div>
</div>
