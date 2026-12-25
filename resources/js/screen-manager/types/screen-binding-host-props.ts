type BindingComponent = () => null;

export default interface ScreenBindingHostProps {
  bindings: readonly BindingComponent[];
}
