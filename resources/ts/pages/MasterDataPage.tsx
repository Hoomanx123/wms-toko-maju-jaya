import { useCallback, useEffect, useState, type FormEvent } from 'react';
import { Plus, RotateCcw, Search, SquarePen, Tags, Trash2, Truck, X } from 'lucide-react';
import { ConfirmDeleteModal } from '../components/ConfirmDeleteModal';
import { Modal } from '../components/Modal';
import { Pagination } from '../components/Pagination';
import { EmptyTableRow, SkeletonRows } from '../components/TableState';
import { ApiError, apiRequest, buildQuery, formatNumber, showToast } from '../lib/api';
import type { CategoryRecord, Pagination as PaginationData, SupplierRecord } from '../types';

type MasterKind = 'categories' | 'suppliers';
type MasterRecord = CategoryRecord & SupplierRecord;

interface FieldDef {
  name: 'name' | 'description' | 'phone' | 'address';
  label: string;
  placeholder: string;
  required?: boolean;
  max: number;
  type?: 'text' | 'textarea';
}

interface MasterConfig {
  endpoint: MasterKind;
  resourceKey: 'category' | 'supplier';
  heading: string;
  singular: string;
  subtitleSuffix: string;
  addLabel: string;
  searchPlaceholder: string;
  columns: { header: string; render: (row: MasterRecord) => string }[];
  fields: FieldDef[];
}

const MASTER_CONFIG: Record<MasterKind, MasterConfig> = {
  categories: {
    endpoint: 'categories',
    resourceKey: 'category',
    heading: 'Kategori Barang',
    singular: 'Kategori',
    subtitleSuffix: 'kategori terdaftar',
    addLabel: 'Tambah Kategori',
    searchPlaceholder: 'Cari kategori',
    columns: [
      { header: 'Nama Kategori', render: (row) => row.name },
      { header: 'Keterangan', render: (row) => row.description || '-' },
    ],
    fields: [
      {
        name: 'name',
        label: 'Nama kategori',
        placeholder: 'Mis. Bahan Bangunan',
        required: true,
        max: 100,
      },
      {
        name: 'description',
        label: 'Keterangan',
        placeholder: 'Catatan singkat jenis barang (opsional)',
        type: 'textarea',
        max: 255,
      },
    ],
  },
  suppliers: {
    endpoint: 'suppliers',
    resourceKey: 'supplier',
    heading: 'Supplier',
    singular: 'Supplier',
    subtitleSuffix: 'supplier terdaftar',
    addLabel: 'Tambah Supplier',
    searchPlaceholder: 'Cari nama / telepon supplier',
    columns: [
      { header: 'Nama Supplier', render: (row) => row.name },
      { header: 'Telepon', render: (row) => row.phone || '-' },
      { header: 'Alamat', render: (row) => row.address || '-' },
    ],
    fields: [
      {
        name: 'name',
        label: 'Nama supplier',
        placeholder: 'Mis. PT Sumber Jaya',
        required: true,
        max: 100,
      },
      {
        name: 'phone',
        label: 'Telepon',
        placeholder: 'Mis. 0812-3456-7890',
        max: 20,
      },
      {
        name: 'address',
        label: 'Alamat',
        placeholder: 'Alamat lengkap gudang atau kantor supplier',
        type: 'textarea',
        max: 255,
      },
    ],
  },
};

interface MasterListPayload {
  items: MasterRecord[];
  pagination: PaginationData;
}

interface MasterDataPageProps {
  kind: MasterKind;
}

export function MasterDataPage({ kind }: MasterDataPageProps) {
  const config = MASTER_CONFIG[kind];
  const RowIcon = kind === 'categories' ? Tags : Truck;

  const [rows, setRows] = useState<MasterRecord[]>([]);
  const [pagination, setPagination] = useState<PaginationData | null>(null);
  const [page, setPage] = useState(1);
  const [queryInput, setQueryInput] = useState('');
  const [debouncedQuery, setDebouncedQuery] = useState('');
  const [loading, setLoading] = useState(true);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);

  const [editorOpen, setEditorOpen] = useState(false);
  const [editingRecord, setEditingRecord] = useState<MasterRecord | null>(null);
  const [formValues, setFormValues] = useState<Record<string, string>>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);

  const [deleteTarget, setDeleteTarget] = useState<MasterRecord | null>(null);
  const [deleting, setDeleting] = useState(false);

  useEffect(() => {
    setPage(1);
    setQueryInput('');
    setDebouncedQuery('');
    setErrorMessage(null);
    setEditorOpen(false);
    setDeleteTarget(null);
  }, [kind]);

  useEffect(() => {
    const timer = window.setTimeout(() => {
      setDebouncedQuery(queryInput.trim());
      setPage(1);
    }, 250);
    return () => window.clearTimeout(timer);
  }, [queryInput]);

  const loadRows = useCallback(
    async (targetPage = page) => {
      setLoading(true);
      setErrorMessage(null);
      try {
        const qs = buildQuery({ q: debouncedQuery, page: targetPage });
        const res = await apiRequest<MasterListPayload>(`${config.endpoint}?${qs}`);
        setRows(res.data.items || []);
        setPagination(res.data.pagination);
        setPage(res.data.pagination?.page || targetPage);
      } catch (error) {
        setErrorMessage(error instanceof Error ? error.message : 'Gagal memuat data.');
      } finally {
        setLoading(false);
      }
    },
    [config.endpoint, debouncedQuery, page],
  );

  useEffect(() => {
    loadRows(page);
  }, [kind, debouncedQuery, page, loadRows]);

  const openAddModal = () => {
    setFormError(null);
    setEditingRecord(null);
    const initial: Record<string, string> = {};
    config.fields.forEach((f) => {
      initial[f.name] = '';
    });
    setFormValues(initial);
    setEditorOpen(true);
  };

  const openEditModal = async (id: number) => {
    setFormError(null);
    try {
      const res = await apiRequest<Record<string, MasterRecord>>(`${config.endpoint}/${id}`);
      const record = res.data[config.resourceKey] ?? (res.data as unknown as MasterRecord);
      setEditingRecord(record);
      const initial: Record<string, string> = {};
      config.fields.forEach((f) => {
        initial[f.name] = String(record[f.name] ?? '');
      });
      setFormValues(initial);
      setEditorOpen(true);
    } catch (error) {
      showToast(error instanceof Error ? error.message : 'Gagal memuat detail data.', 'error');
    }
  };

  const handleSave = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setFormError(null);
    setSaving(true);

    try {
      const path = editingRecord
        ? `${config.endpoint}/${editingRecord.id}/update`
        : config.endpoint;
      const res = await apiRequest<MasterRecord>(path, {
        method: 'POST',
        body: formValues,
      });
      setEditorOpen(false);
      await loadRows(page);
      showToast(res.message || 'Data berhasil disimpan.', 'success');
    } catch (error) {
      setFormError(error instanceof ApiError ? error.message : 'Gagal menyimpan data.');
    } finally {
      setSaving(false);
    }
  };

  const handleConfirmDelete = async () => {
    if (!deleteTarget) return;
    setDeleting(true);
    try {
      const res = await apiRequest(`${config.endpoint}/${deleteTarget.id}/delete`, {
        method: 'POST',
      });
      setDeleteTarget(null);
      await loadRows(page);
      showToast(res.message || `${config.singular} berhasil dihapus.`, 'success');
    } catch (error) {
      setDeleteTarget(null);
      showToast(error instanceof Error ? error.message : 'Gagal menghapus data.', 'error');
    } finally {
      setDeleting(false);
    }
  };

  const totalColumns = config.columns.length + 3;
  const hasSearch = Boolean(queryInput.trim());

  const resetSearch = () => {
    setQueryInput('');
    setDebouncedQuery('');
    setPage(1);
  };

  return (
    <div className="crud-page">
      <div className="wms-page-head">
        <div>
          <h2 className="page-heading">{config.heading}</h2>
          <p className="page-sub">
            <span className="num">{pagination ? formatNumber(pagination.total) : '–'}</span>{' '}
            {config.subtitleSuffix}
          </p>
        </div>
        <button
          type="button"
          className="btn btn-primary-ui cta-btn"
          onClick={openAddModal}
        >
          <Plus size={16} strokeWidth={1.75} /> {config.addLabel}
        </button>
      </div>

      {errorMessage ? (
        <div className="alert alert-danger mb-0" role="alert">
          {errorMessage}
        </div>
      ) : null}

      <div className="wms-table-card">
        <div className="wms-filter-bar">
          <div className="wms-toolbar">
            <div className="field-wrap wms-search-wrap">
              <Search size={16} className="field-icon" />
              <input
                className="form-control search-control"
                type="search"
                placeholder={config.searchPlaceholder}
                value={queryInput}
                onChange={(e) => setQueryInput(e.target.value)}
              />
              {queryInput ? (
                <button
                  type="button"
                  className="wms-clear-btn"
                  aria-label="Bersihkan pencarian"
                  onClick={resetSearch}
                >
                  <X size={13} strokeWidth={2} />
                </button>
              ) : null}
            </div>
          </div>
        </div>

        <div className="table-responsive">
          <table className="table table-ui align-middle mb-0">
            <thead>
              <tr>
                <th>No</th>
                {config.columns.map((col) => (
                  <th key={col.header}>{col.header}</th>
                ))}
                <th>Jumlah Barang</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody data-table-body>
              {loading ? (
                <SkeletonRows columns={totalColumns} rows={5} />
              ) : rows.length === 0 ? (
                <EmptyTableRow
                  colSpan={totalColumns}
                  icon={<RowIcon size={20} strokeWidth={1.6} />}
                  title={
                    hasSearch
                      ? `${config.singular} tidak ditemukan`
                      : `Belum ada ${config.singular.toLowerCase()}`
                  }
                  description={
                    hasSearch
                      ? 'Coba kata kunci lain atau bersihkan pencarian.'
                      : `Tambahkan ${config.singular.toLowerCase()} baru agar dapat dipilih pada data barang.`
                  }
                  action={
                    hasSearch ? (
                      <button type="button" className="wms-reset-btn" onClick={resetSearch}>
                        <RotateCcw size={13} /> Reset pencarian
                      </button>
                    ) : (
                      <button type="button" className="btn-soft" onClick={openAddModal}>
                        <Plus size={14} /> {config.addLabel}
                      </button>
                    )
                  }
                />
              ) : (
                rows.map((row, idx) => {
                  const rowNo =
                    ((pagination?.page || 1) - 1) * (pagination?.per_page || 10) + idx + 1;

                  return (
                    <tr key={row.id}>
                      <td>{rowNo}</td>
                      {config.columns.map((col, colIdx) => (
                        <td key={col.header} className={colIdx === 0 ? 'fw-medium' : ''}>
                          {colIdx === 0 ? (
                            <span className="fx-name">
                              <RowIcon size={16} strokeWidth={1.5} className="fx-row-icon" />
                              <span>{col.render(row)}</span>
                            </span>
                          ) : (
                            col.render(row)
                          )}
                        </td>
                      ))}
                      <td>
                        <span className="count-pill num">{row.item_count}</span>
                      </td>
                      <td className="text-nowrap">
                        <button
                          type="button"
                          className="icon-btn"
                          aria-label="Edit"
                          data-tip="Edit"
                          onClick={() => openEditModal(row.id)}
                        >
                          <SquarePen size={16} strokeWidth={1.5} />
                        </button>
                        <button
                          type="button"
                          className="icon-btn icon-btn-danger"
                          aria-label="Hapus"
                          data-tip="Hapus"
                          onClick={() => setDeleteTarget(row)}
                        >
                          <Trash2 size={16} strokeWidth={1.5} />
                        </button>
                      </td>
                    </tr>
                  );
                })
              )}
            </tbody>
          </table>
        </div>
      </div>

      <Pagination pagination={pagination} onPageChange={(next) => setPage(next)} />

      <Modal
        open={editorOpen}
        title={`${editingRecord ? 'Ubah' : 'Tambah'} ${config.singular}`}
        onClose={() => !saving && setEditorOpen(false)}
        footer={
          <>
            <button
              type="button"
              className="btn btn-outline-secondary"
              disabled={saving}
              onClick={() => setEditorOpen(false)}
            >
              Batal
            </button>
            <button type="submit" form="master-editor-form" className="btn btn-primary-ui" disabled={saving}>
              {saving ? 'Menyimpan…' : 'Simpan'}
            </button>
          </>
        }
      >
        <form id="master-editor-form" onSubmit={handleSave}>
          {formError ? (
            <div className="alert alert-danger" role="alert" aria-live="polite">
              {formError}
            </div>
          ) : null}

          {config.fields.map((field, index) => (
            <div
              className={index === config.fields.length - 1 ? 'mb-0' : 'mb-3'}
              key={field.name}
            >
              <label className="form-label" htmlFor={`edit-${field.name}`}>
                {field.label}
              </label>
              {field.type === 'textarea' ? (
                <textarea
                  id={`edit-${field.name}`}
                  className="form-control"
                  rows={2}
                  maxLength={field.max}
                  placeholder={field.placeholder}
                  required={field.required}
                  value={formValues[field.name] ?? ''}
                  onChange={(e) =>
                    setFormValues((prev) => ({ ...prev, [field.name]: e.target.value }))
                  }
                />
              ) : (
                <input
                  id={`edit-${field.name}`}
                  className="form-control"
                  type="text"
                  maxLength={field.max}
                  placeholder={field.placeholder}
                  required={field.required}
                  value={formValues[field.name] ?? ''}
                  onChange={(e) =>
                    setFormValues((prev) => ({ ...prev, [field.name]: e.target.value }))
                  }
                />
              )}
            </div>
          ))}
        </form>
      </Modal>

      <ConfirmDeleteModal
        open={deleteTarget !== null}
        message={
          deleteTarget && Number(deleteTarget.item_count) > 0
            ? `${config.singular} “${deleteTarget.name}” masih dipakai oleh ${deleteTarget.item_count} barang dan kemungkinan tidak dapat dihapus sebelum barang dipindahkan.`
            : `Hapus ${config.singular.toLowerCase()}${deleteTarget ? ` “${deleteTarget.name}”` : ''}? Tindakan ini tidak dapat dibatalkan.`
        }
        submitting={deleting}
        onCancel={() => setDeleteTarget(null)}
        onConfirm={handleConfirmDelete}
      />
    </div>
  );
}
