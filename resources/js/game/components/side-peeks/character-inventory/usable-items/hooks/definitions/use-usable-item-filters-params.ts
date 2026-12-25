export default interface UseUsableItemFiltersParams {
  initial_filter?: string;
  setFilters: (filters: Record<string, boolean>) => void;
}
