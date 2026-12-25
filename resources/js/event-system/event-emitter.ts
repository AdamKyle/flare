import EventEmitterDefinition from './deffintions/event-emitter-deffinition';
import EventMapDefinition from './deffintions/event-map-definition';

// Method syntax keeps parameters bivariant, so every typed listener can be stored and called with its own arguments.
type StoredListener = {
  invoke(...args: unknown[]): void;
}['invoke'];

export default class EventEmitter<
  T extends EventMapDefinition,
> implements EventEmitterDefinition<T> {
  private listeners: {
    [K in keyof T]?: StoredListener[];
  } = {};

  on<K extends keyof T>(
    eventType: K,
    listener: T[K] extends [infer FirstArg, infer SecondArg]
      ? (arg1: FirstArg, arg2: SecondArg) => void
      : T[K] extends [infer FirstArg]
        ? (arg1: FirstArg) => void
        : (data: T[K]) => void
  ): void {
    if (!this.listeners[eventType]) {
      this.listeners[eventType] = [];
    }
    this.listeners[eventType]?.push(listener);
  }

  emit<K extends keyof T>(
    eventType: K,
    ...args: T[K] extends [infer FirstArg, infer SecondArg]
      ? [FirstArg, SecondArg]
      : T[K] extends [infer FirstArg]
        ? [FirstArg]
        : [T[K]]
  ): void {
    const eventListeners = this.listeners[eventType];
    if (eventListeners) {
      eventListeners.forEach((listener) => {
        listener(...args);
      });
    }
  }

  off<K extends keyof T>(
    eventType: K,
    listener: T[K] extends [infer FirstArg, infer SecondArg]
      ? (arg1: FirstArg, arg2: SecondArg) => void
      : T[K] extends [infer FirstArg]
        ? (arg1: FirstArg) => void
        : (data: T[K]) => void
  ): void {
    const eventListeners = this.listeners[eventType];
    if (eventListeners) {
      this.listeners[eventType] = eventListeners.filter(
        (storedListener) => storedListener !== listener
      );
    }
  }
}
