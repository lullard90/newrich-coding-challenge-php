import { useState, useEffect } from 'react';
import styles from './App.module.css';

const API_BASE = import.meta.env.VITE_API_BASE_URL ?? '/api';

function SortIcon({ field, sortField, direction }) {
  if (sortField !== field) {
    return <span className={styles.sortIconInactive}>↕</span>;
  }
  return <span className={styles.sortIconActive}>{direction === 'asc' ? '↑' : '↓'}</span>;
}

function StatusBadge({ active }) {
  return (
    <span className={active ? styles.badgeActive : styles.badgeInactive}>
      {active ? 'Active' : 'Inactive'}
    </span>
  );
}

export default function App() {
  const [items, setItems] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  const [search, setSearch] = useState('');
  const [filter, setFilter] = useState('all');
  const [sortField, setSortField] = useState('name');
  const [direction, setDirection] = useState('asc');

  useEffect(() => {
    const controller = new AbortController();

    const fetchItems = async () => {
      setLoading(true);
      setError(null);

      const params = new URLSearchParams({ filter, sort: sortField, direction });
      if (search) params.set('search', search);

      try {
        const res = await fetch(`${API_BASE}?${params}`, { signal: controller.signal });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        setItems(await res.json());
      } catch (err) {
        if (err.name !== 'AbortError') setError(err.message);
      } finally {
        if (!controller.signal.aborted) setLoading(false);
      }
    };

    fetchItems();

    return () => controller.abort();
  }, [filter, sortField, direction, search]);

  function handleSort(field) {
    if (sortField === field) {
      setDirection((d) => (d === 'asc' ? 'desc' : 'asc'));
    } else {
      setSortField(field);
      setDirection('asc');
    }
  }

  return (
    <div className={styles.page}>
      <header className={styles.header}>
        <h1 className={styles.title}>Items</h1>
        <p className={styles.subtitle}>{items.length} result{items.length !== 1 ? 's' : ''}</p>
      </header>

      <div className={styles.controls}>
        <input
          type="search"
          className={styles.searchInput}
          placeholder="Search by name…"
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          aria-label="Search items"
        />

        <div className={styles.filterGroup} role="group" aria-label="Filter by status">
          {['all', 'active', 'inactive'].map((f) => (
            <button
              key={f}
              className={`${styles.filterBtn} ${filter === f ? styles.filterBtnActive : ''}`}
              onClick={() => setFilter(f)}
            >
              {f.charAt(0).toUpperCase() + f.slice(1)}
            </button>
          ))}
        </div>
      </div>

      {error && (
        <div className={styles.error} role="alert">
          Could not load data — {error}
        </div>
      )}

      {loading ? (
        <div className={styles.loading} aria-live="polite">Loading…</div>
      ) : (
        <div className={styles.tableWrapper}>
          <table className={styles.table}>
            <thead>
              <tr>
                <th
                  className={styles.th}
                  onClick={() => handleSort('name')}
                  aria-sort={sortField === 'name' ? (direction === 'asc' ? 'ascending' : 'descending') : 'none'}
                >
                  <span className={styles.thInner}>
                    Name
                    <SortIcon field="name" sortField={sortField} direction={direction} />
                  </span>
                </th>
                <th
                  className={styles.th}
                  onClick={() => handleSort('active')}
                  aria-sort={sortField === 'active' ? (direction === 'asc' ? 'ascending' : 'descending') : 'none'}
                >
                  <span className={styles.thInner}>
                    Status
                    <SortIcon field="active" sortField={sortField} direction={direction} />
                  </span>
                </th>
              </tr>
            </thead>
            <tbody>
              {items.length === 0 ? (
                <tr>
                  <td colSpan={2} className={styles.empty}>No items match your filters.</td>
                </tr>
              ) : (
                items.map((item, i) => (
                  <tr key={i} className={styles.row}>
                    <td className={styles.td}>{item.name}</td>
                    <td className={styles.td}>
                      <StatusBadge active={item.active} />
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}
