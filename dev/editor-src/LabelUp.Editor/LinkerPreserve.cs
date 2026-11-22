using System.Diagnostics.CodeAnalysis;
using Microsoft.AspNetCore.Components;
using Microsoft.AspNetCore.Components.Web;

namespace LabelUp.Editor;

/// <summary>
/// ILLink가 이벤트 인자·포커스 확장 메서드를 잘라 내지 않게 붙잡아 둔다.
/// WASM에서 ShiftKey/FocusAsync가 없어지면 표 편집 중 화면 오류가 난다.
/// </summary>
internal static class LinkerPreserve
{
    [DynamicDependency(DynamicallyAccessedMemberTypes.PublicProperties, typeof(KeyboardEventArgs))]
    [DynamicDependency(DynamicallyAccessedMemberTypes.PublicProperties, typeof(MouseEventArgs))]
    [DynamicDependency(DynamicallyAccessedMemberTypes.PublicProperties, typeof(PointerEventArgs))]
    [DynamicDependency(DynamicallyAccessedMemberTypes.PublicProperties, typeof(WheelEventArgs))]
    [DynamicDependency(DynamicallyAccessedMemberTypes.PublicProperties, typeof(DragEventArgs))]
    [DynamicDependency(DynamicallyAccessedMemberTypes.PublicProperties, typeof(ChangeEventArgs))]
    [DynamicDependency(DynamicallyAccessedMemberTypes.PublicMethods, typeof(ElementReferenceExtensions))]
    public static void Keep()
    {
    }
}
