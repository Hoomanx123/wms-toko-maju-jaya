import { useEffect, type ReactNode } from 'react';
import { createPortal } from 'react-dom';

interface ModalProps {
  open: boolean;
  title: string;
  onClose: () => void;
  children: ReactNode;
  footer?: ReactNode;
  dialogClassName?: string;
  modalClassName?: string;
  labelledBy?: string;
}

export function Modal({
  open,
  title,
  onClose,
  children,
  footer,
  dialogClassName = 'modal-dialog-scrollable',
  modalClassName = '',
  labelledBy = 'wms-modal-title',
}: ModalProps) {
  useEffect(() => {
    if (!open) return;

    const handleKeyDown = (event: KeyboardEvent) => {
      if (event.key === 'Escape') {
        onClose();
      }
    };

    document.addEventListener('keydown', handleKeyDown);
    const previousOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';

    return () => {
      document.removeEventListener('keydown', handleKeyDown);
      document.body.style.overflow = previousOverflow;
    };
  }, [open, onClose]);

  if (!open) return null;

  return createPortal(
    <>
      <div className="modal-backdrop fade show" onClick={onClose} />
      <div
        className={`modal fade show ${modalClassName}`.trim()}
        tabIndex={-1}
        role="dialog"
        aria-modal="true"
        aria-labelledby={labelledBy}
        onClick={(event) => {
          if (event.target === event.currentTarget) {
            onClose();
          }
        }}
      >
        <div className={`modal-dialog ${dialogClassName}`.trim()}>
          <div className="modal-content">
            {title ? (
              <div className="modal-header">
                <h2 className="modal-title fs-5" id={labelledBy}>
                  {title}
                </h2>
                <button type="button" className="btn-close" aria-label="Tutup" onClick={onClose} />
              </div>
            ) : null}
            <div className="modal-body">{children}</div>
            {footer ? <div className="modal-footer">{footer}</div> : null}
          </div>
        </div>
      </div>
    </>,
    document.body,
  );
}
