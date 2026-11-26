import { useApiHandler } from 'api-handler/hooks/use-api-handler';
import { resolveApiErrorMessage } from 'api-handler/utils/resolve-api-error-message';
import axios from 'axios';
import { useCallback, useEffect, useRef, useState } from 'react';

import UseFetchMapPopulationDefinition from './definitions/use-fetch-map-population-definition';
import { useMapPopulationLiveRefresh } from '../../websockets/hooks/use-map-population-live-refresh';
import MapPopulationDefinition from '../definitions/map-population-definition';
import { MapApiUrls } from '../enums/map-api-urls';

export const useFetchMapPopulation = (
  gameMapId: number
): UseFetchMapPopulationDefinition => {
  const { apiHandler, getUrl } = useApiHandler();

  const [data, setData] = useState<MapPopulationDefinition | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] =
    useState<UseFetchMapPopulationDefinition['error']>(null);
  const [refreshKey, setRefreshKey] = useState(0);

  useMapPopulationLiveRefresh(() => setRefreshKey((key) => key + 1));

  const requestGenerationRef = useRef(0);
  const abortControllerRef = useRef<AbortController | null>(null);

  const fetchResource = useCallback(async () => {
    requestGenerationRef.current += 1;
    const requestGeneration = requestGenerationRef.current;

    abortControllerRef.current?.abort();
    const controller = new AbortController();
    abortControllerRef.current = controller;

    setError(null);

    try {
      const result = await apiHandler.get<
        MapPopulationDefinition,
        Record<string, never>
      >(getUrl(MapApiUrls.MAP_POPULATION), { signal: controller.signal });

      if (requestGenerationRef.current !== requestGeneration) {
        return;
      }

      setData(result);
    } catch (errorInstance) {
      if (axios.isCancel(errorInstance)) {
        return;
      }

      if (requestGenerationRef.current !== requestGeneration) {
        return;
      }

      setError({
        message: resolveApiErrorMessage(
          errorInstance,
          'Unable to load who is online on this map.'
        ),
      });
    } finally {
      if (requestGenerationRef.current === requestGeneration) {
        setLoading(false);
      }
    }
  }, [apiHandler, getUrl]);

  useEffect(() => {
    void fetchResource();

    return () => {
      abortControllerRef.current?.abort();
    };
  }, [fetchResource, gameMapId, refreshKey]);

  return { data, loading, error };
};
