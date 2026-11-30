#include <format>
#include <string>

namespace app {
template <typename T>
concept Named = requires(T t) { { t.name } -> std::convertible_to<std::string>; };

struct User { std::string name; };

auto greet(const Named auto& user) -> std::string {
    return std::format("Hello, {}!", user.name);
}
} // namespace app
