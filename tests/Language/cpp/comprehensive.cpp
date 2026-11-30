// Comprehensive C++ fixture.
#include <algorithm>
#include <iostream>
#include <map>
#include <memory>
#include <string>
#include <vector>
#include "shapes.hpp"

namespace geometry {

/**
 * Base class for all shapes.
 */
class Shape {
public:
    explicit Shape(std::string name) : name_(std::move(name)), id_{next_id++} {}
    Shape(const Shape &) = delete;
    Shape &operator=(const Shape &) = delete;
    virtual ~Shape() = default;

    [[nodiscard]] virtual double area() const noexcept = 0;
    virtual void describe(std::ostream &out) const;

    const std::string &name() const { return name_; }

protected:
    static inline int next_id = 0;

private:
    std::string name_;
    int id_;
    mutable bool cached_ = false;
};

class Circle final : public Shape {
public:
    explicit Circle(double radius) : Shape("circle"), radius_(radius) {}
    double area() const noexcept override { return 3.14159 * radius_ * radius_; }

private:
    double radius_;
};

struct Rectangle : Shape {
    Rectangle(double w, double h) : Shape{"rectangle"}, width(w), height(h) {}
    double area() const noexcept override { return width * height; }
    double width, height;
};

void Shape::describe(std::ostream &out) const {
    out << name_ << " #" << id_ << ": " << area() << '\n';
}

enum class Unit : unsigned char { Millimeter, Centimeter, Meter };
enum Legacy { LegacyA, LegacyB = 4 };

union Number {
    int i;
    float f;
};

using ShapePtr = std::unique_ptr<Shape>;
typedef std::vector<ShapePtr> ShapeList;

template <typename T>
class Stack {
public:
    void push(const T &value) { items_.push_back(value); }
    T pop() {
        T top = items_.back();
        items_.pop_back();
        return top;
    }
    bool empty() const { return items_.empty(); }

private:
    std::vector<T> items_;
};

template <typename Key, typename Value>
Value find_or(const std::map<Key, Value> &map, const Key &key, Value fallback) {
    auto it = map.find(key);
    return it != map.end() ? it->second : fallback;
}

template <>
class Stack<bool> {};

} // namespace geometry

namespace fs = std::filesystem;
using namespace geometry;

int main(int argc, char **argv) {
    ShapeList shapes;
    shapes.push_back(std::make_unique<Circle>(2.0));
    shapes.emplace_back(new Rectangle(3.0, 4.0));

    std::sort(shapes.begin(), shapes.end(), [](const ShapePtr &a, const ShapePtr &b) {
        return a->area() < b->area();
    });

    for (const auto &shape : shapes) {
        shape->describe(std::cout);
    }

    Stack<int> numbers;
    numbers.push(42);
    Unit unit = Unit::Meter;
    auto *raw = dynamic_cast<Circle *>(shapes.front().get());
    const auto total = static_cast<long>(shapes.size()) + sizeof(Number);

    try {
        if (raw == nullptr || argc > 1) {
            throw std::runtime_error("unexpected shape");
        }
    } catch (const std::exception &error) {
        std::cerr << error.what() << std::endl;
        return 1;
    }

    delete[] argv[0] ? nullptr : nullptr;
    return unit == Unit::Meter && total > 0 ? 0 : 1;
}
