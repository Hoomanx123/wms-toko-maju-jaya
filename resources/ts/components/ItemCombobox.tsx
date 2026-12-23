import { useEffect, useMemo, useRef, useState } from 'react';
import { ChevronDown, Search, X } from 'lucide-react';
import type { TransactionItemOption } from '../types';

interface ItemComboboxProps {
  items: TransactionItemOption[];
  value: string;
  onChange: (itemId: string) => void;
  placeholder?: string;
  allowAll?: boolean;
  allLabel?: string;
  id?: string;
}

export function ItemCombobox({
  items,
  value,
  onChange,
  placeholder = 'Cari kode atau nama barang…',
  allowAll = false,
  allLabel = 'Semua barang',
  id,
}: ItemComboboxProps) {
  const [open, setOpen] = useState(false);
  const [query, setQuery] = useState('');
  const [activeIndex, setActiveIndex] = useState(0);
  const wrapRef = useRef<HTMLDivElement | null>(null);
  const inputRef = useRef<HTMLInputElement | null>(null);

  const selected = useMemo(
    () => items.find((item) => String(item.id) === String(value)) ?? null,
    [items, value],
  );

  const filtered = useMemo(() => {
    const q = query.trim().toLowerCase();
    if (!q) return items;
    return items.filter(
      (item) =>
        item.code.toLowerCase().includes(q) || item.name.toLowerCase().includes(q),
    );
  }, [items, query]);

  useEffect(() => {
    const handleOutside = (event: MouseEvent) => {
      if (wrapRef.current && !wrapRef.current.contains(event.target as Node)) {
        setOpen(false);
      }
    };
    document.addEventListener('mousedown', handleOutside);
    return () => document.removeEventListener('mousedown', handleOutside);
  }, []);

  useEffect(() => {
    setActiveIndex(0);
  }, [query, open]);

  const selectItem = (nextId: string) => {
    onChange(nextId);
    setOpen(false);
    setQuery('');
  };

  const handleKeyDown = (event: React.KeyboardEvent<HTMLInputElement>) => {
    if (event.key === 'Escape') {
      setOpen(false);
      return;
    }
    if (!open && (event.key === 'ArrowDown' || event.key === 'Enter')) {
      setOpen(true);
      return;
    }
    if (event.key === 'ArrowDown') {
      event.preventDefault();
      setActiveIndex((prev) => Math.min(filtered.length - 1, prev + 1));
    } else if (event.key === 'ArrowUp') {
      event.preventDefault();
      setActiveIndex((prev) => Math.max(0, prev - 1));
    } else if (event.key === 'Enter' && open) {
      event.preventDefault();
      const exact = items.find(
        (item) => item.code.toLowerCase() === query.trim().toLowerCase(),
      );
      const target = exact ?? filtered[activeIndex];
      if (target) {
        selectItem(String(target.id));
      }
    }
  };

  return (
    <div className="wms-combobox" ref={wrapRef}>
      <button
        id={id}
        type="button"
        className={`form-select wms-combobox-trigger ${!selected && !allowAll ? 'is-placeholder' : ''}`}
        aria-expanded={open}
        onClick={() => {
          setOpen((prev) => !prev);
          window.setTimeout(() => inputRef.current?.focus(), 20);
        }}
      >
        <span className="wms-combobox-text">
          {selected
            ? `${selected.code} — ${selected.name} (${selected.stock} ${selected.unit})`
            : allowAll
              ? allLabel
              : 'Pilih barang…'}
        </span>
        <ChevronDown size={15} className="wms-combobox-caret" />
      </button>

      {open ? (
        <div className="wms-combobox-menu" role="listbox">
          <div className="wms-combobox-search">
            <Search size={14} className="wms-combobox-search-ico" />
            <input
              ref={inputRef}
              type="text"
              className="form-control form-control-sm"
              placeholder={placeholder}
              value={query}
              onChange={(e) => setQuery(e.target.value)}
              onKeyDown={handleKeyDown}
            />
            {query ? (
              <button
                type="button"
                className="wms-combobox-clear"
                aria-label="Hapus kata kunci"
                onClick={() => setQuery('')}
              >
                <X size={12} />
              </button>
            ) : null}
          </div>

          <div className="wms-combobox-list">
            {allowAll ? (
              <button
                type="button"
                className={`wms-combobox-option ${value === '' ? 'is-selected' : ''}`}
                onClick={() => selectItem('')}
              >
                <span>{allLabel}</span>
              </button>
            ) : null}

            {filtered.length === 0 ? (
              <div className="wms-combobox-empty">Tidak ada barang yang cocok.</div>
            ) : (
              filtered.map((item, idx) => {
                const isSelected = String(item.id) === String(value);
                const isActive = idx === activeIndex;
                return (
                  <button
                    key={item.id}
                    type="button"
                    className={`wms-combobox-option ${isSelected ? 'is-selected' : ''} ${isActive ? 'is-active' : ''}`}
                    onClick={() => selectItem(String(item.id))}
                  >
                    <span className="wms-combobox-opt-main">
                      <span className="wms-code-chip num">{item.code}</span>
                      <span className="wms-combobox-opt-name">{item.name}</span>
                    </span>
                    <span className="wms-combobox-opt-stock num">
                      {item.stock} {item.unit}
                    </span>
                  </button>
                );
              })
            )}
          </div>
        </div>
      ) : null}
    </div>
  );
}
