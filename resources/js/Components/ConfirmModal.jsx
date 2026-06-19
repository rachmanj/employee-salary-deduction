import { Modal } from 'antd';

export default function ConfirmModal({ open, title, message, onConfirm, onCancel, confirmLabel = 'Confirm', danger = true }) {
    return (
        <Modal
            title={title}
            open={open}
            onOk={onConfirm}
            onCancel={onCancel}
            okText={confirmLabel}
            okButtonProps={{ danger }}
            cancelText="Cancel"
        >
            <p>{message}</p>
        </Modal>
    );
}
