// C++20 language features.
module;
#include <compare>
export module geometry.shapes;
import std;
import <vector>;

export namespace geometry::inline v2 {

template <typename T>
concept Arithmetic = std::integral<T> || std::floating_point<T>;

template <Arithmetic T>
struct Point {
    T x{};
    T y{};
    auto operator<=>(const Point &) const = default;
};

template <typename T>
    requires Arithmetic<T>
constexpr T square(T value) noexcept {
    return value * value;
}

consteval int compile_time() { return 42; }
constinit int initialized = compile_time();

auto distance(const Point<double> &a, const Point<double> &b) -> double {
    return std::sqrt(square(a.x - b.x) + square(a.y - b.y));
}

[[nodiscard("check the result")]] [[gnu::always_inline]] inline bool ready() { return true; }

struct [[deprecated]] Legacy {};

std::generator<int> counter(int limit) {
    for (int i = 0; i < limit; ++i) {
        co_yield i;
    }
}

task<int> fetch() {
    auto value = co_await load();
    co_return value + 1;
}

void features() {
    auto [first, second] = std::pair{1, 2.0};
    if (auto it = cache.find(key); it != cache.end()) {
        [[likely]] use(it->second);
    }
    switch (const auto kind = classify(); kind) {
    case Kind::Small: [[fallthrough]];
    default: break;
    }
    auto lambda = [=, this]<typename U>(U &&arg) mutable -> decltype(auto) {
        return std::forward<U>(arg);
    };
    std::vector<int> values{1, 2, 3};
    for (auto value : values | std::views::filter([](int v) { return v % 2 == 0; })) {
        std::println("{}", value);
    }
    static_assert(sizeof(Point<int>) == 2 * sizeof(int));
    bool both = true and not false;
    auto bits = compl 0u bitor 1u;
}

} // namespace geometry::inline v2
