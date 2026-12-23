import { useEffect, useRef } from 'react';
import { AlertTriangle } from 'lucide-react';
import { Modal } from './Modal';

interface ConfirmDeleteModalProps {
  open: boolean;
  message: string;
  submitting?: boolean;
  onCancel: () => void;
  onConfirm: () => void;
}

export function ConfirmDeleteModal({
  open,
  message,
  submitting = false,
  onCancel,
  onConfirm,
}: ConfirmDeleteModalProps) {
  const cancelRef = useRef<HTMLButtonElement | null>(null);

  useEffect(() => {
    if (!open) return;
    const focusTimer = window.setTimeout(() => cancelRef.current?.focus(), 40);
    return () => window.clearTimeout(focusTimer);
  }, [open]);

  return (
    <Modal
      open={open}
      title=""
      onClose={onCancel}
      modalClassName="fx-confirm"
      dialogClassName="modal-dialog-centered modal-sm"
      labelledBy="fx-confirm-title"
      footer={
        <>
          <button
            ref={cancelRef}
            type="button"
            className="btn btn-outline-secondary"
            onClick={onCancel}
            disabled={submitting}
          >
            Batal
          </button>
          <button
            type="button"
            className="btn btn-danger"
            disabled={submitting}
            onClick={onConfirm}
          >
            {submitting ? 'Menghapus…' : 'Hapus'}
          </button>
        </>
      }
    >
      <div className="fx-confirm-icon">
        <AlertTriangle size={22} strokeWidth={1.75} />
      </div>
      <h2 className="fx-confirm-title" id="fx-confirm-title">
        Hapus data ini?
      </h2>
      <p className="fx-confirm-text">{message}</p>
    </Modal>
  );
}
