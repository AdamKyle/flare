import { AxiosErrorDefinition } from 'api-handler/definitions/axios-error-definition';

import MapPopulationDefinition from '../../definitions/map-population-definition';

export default interface UseFetchMapPopulationDefinition {
  data: MapPopulationDefinition | null;
  loading: boolean;
  error: AxiosErrorDefinition | null;
}
